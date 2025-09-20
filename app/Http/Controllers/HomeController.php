<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StudyGroup;
use App\Models\GroupSession;
use App\Models\Assignment;
use App\Models\GroupMaterial;
use App\Models\Contribution;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();

        // Which groups am I in?
        $groupIds = $u->studyGroups()->pluck('study_groups.id');

        // Your groups (top 6) + next session (preloaded)
        $myGroups = $u->studyGroups()
            ->with([
                'sessions' => function ($q) {
                    $q->whereNotNull('starts_at')
                      ->where('starts_at', '>=', now())
                      ->orderBy('starts_at')
                      ->limit(1);
                },
                'categories:id,name', // optional: for displaying chips
            ])
            ->latest('updated_at')
            ->take(6)
            ->get();

        // Deadlines next 7 days (tasks assigned to me, not done)
        $dueSoonTasks = Assignment::query()
            ->whereIn('study_group_id', $groupIds)
            ->join('assignment_user', 'assignments.id', '=', 'assignment_user.assignment_id')
            ->where('assignment_user.user_id', $u->id)
            ->whereNull('assignment_user.done_at')
            ->whereNotNull('assignments.due_at')
            ->where('assignments.due_at', '<=', now()->addDays(7))
            ->orderBy('assignments.due_at')
            ->with('studyGroup:id,name')
            ->select('assignments.*')
            ->take(8)
            ->get();

        // Upcoming sessions (today onward)
        $upcomingSessions = GroupSession::query()
            ->whereIn('study_group_id', $groupIds)
            ->whereNotNull('starts_at')
            ->where('starts_at', '>=', now()->startOfDay())
            ->with('studyGroup:id,name')
            ->orderBy('starts_at')
            ->take(6)
            ->get();

        // Recent activity (last ~30 items then trim to 12)
        $materials = GroupMaterial::query()
            ->whereIn('study_group_id', $groupIds)
            ->with('group:id,name')
            ->latest()
            ->take(20)->get()
            ->map(fn($m) => [
                'type'  => 'material',
                'title' => $m->title ?? 'New material',
                'group_name' => $m->group->name ?? null,
                'time'  => $m->created_at,
                'badge' => 'Material',
                'url'   => route('groups.materials.index', $m->study_group_id),
            ]);

        $contribs = Contribution::query()
            ->whereIn('study_group_id', $groupIds)
            ->with('group:id,name')
            ->latest()
            ->take(20)->get()
            ->map(fn($c) => [
                'type'  => 'post',
                'title' => $c->title ?? 'New post',
                'group_name' => $c->group->name ?? null,
                'time'  => $c->created_at,
                'badge' => 'Post',
                'url'   => route('groups.contributions.show', [$c->study_group_id, $c->id]),
            ]);

        $announcements = collect(); // if/when you add them

        $recentActivity = collect()
            ->merge($materials)
            ->merge($contribs)
            ->merge($announcements)
            ->sortByDesc('time')
            ->values()
            ->take(12);

        // Recommended (based on user preferences overlap)
        $prefIds = $u->preferredCategories()->pluck('categories.id');

        $recommended = collect();
        if ($prefIds->isNotEmpty()) {
            $recommended = StudyGroup::query()
                ->whereDoesntHave('members', fn($q) => $q->where('users.id', $u->id))
                ->withCount([
                    'categories as overlap' => fn($q) => $q->whereIn('categories.id', $prefIds),
                    'members',
                ])
                ->whereHas('categories', fn($q) => $q->whereIn('categories.id', $prefIds))
                ->orderByDesc('overlap')
                ->orderByDesc('updated_at')
                ->take(6)
                ->get();
        }
        if ($recommended->isEmpty()) {
            $recommended = StudyGroup::query()
                ->withCount('members')
                ->orderByDesc('members_count')
                ->orderByDesc('updated_at')
                ->take(6)
                ->get();
        }

        return view('home.index', [
            'myGroups'         => $myGroups,
            'dueSoonTasks'     => $dueSoonTasks,
            'upcomingSessions' => $upcomingSessions,
            'recentActivity'   => $recentActivity,
            'recommended'      => $recommended,
        ]);
    }
}
