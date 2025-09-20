<?php

namespace App\Http\Controllers;

use App\Models\StudyGroup;
use App\Models\Contribution;
use App\Models\GroupMaterial;
use Illuminate\Http\Request;

class GroupSearchController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(StudyGroup $group, Request $request)
    {
        // Membership gate (reuse contribution create policy)
        $this->authorize('create', [Contribution::class, $group]);

        $q = trim((string) $request->query('q', ''));

        $contribs = $q === '' ? collect() :
            Contribution::query()
                ->where('study_group_id', $group->id)
                ->search($q)
                ->with(['user:id,name', 'tags:id,name,slug'])
                ->withCount(['helpfuls', 'comments'])
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();

        $materials = $q === '' ? collect() :
            GroupMaterial::query()
                ->where('study_group_id', $group->id)
                ->search($q)
                ->with('tags:id,name,slug')
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();

        return view('groups.search.index', compact('group','q','contribs','materials'));
    }

    public function global(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return view('search.index', [
                'q' => $q,
                'groups' => collect(),
                'materials' => collect(),
                'tasks' => collect(),
                'contribs' => collect(),
            ]);
        }

        // limit to groups the user belongs to
        $groupIds = $user->studyGroups()->pluck('study_groups.id');

        $groups = StudyGroup::query()
            ->whereIn('id', $groupIds)
            ->where('name', 'like', "%{$q}%")
            ->orderBy('name')
            ->limit(20)->get();

        $materials = GroupMaterial::query()
            ->whereIn('study_group_id', $groupIds)
            ->when(method_exists(GroupMaterial::class, 'search'),
                fn($qq)=>$qq->search($q),
                fn($qq)=>$qq->where('title','like',"%{$q}%"))
            ->with('tags:id,name,slug','group:id,name')
            ->latest()->limit(20)->get();

        $tasks = Assignment::query()
            ->whereIn('study_group_id', $groupIds)
            ->where('title','like',"%{$q}%")
            ->with('studyGroup:id,name')
            ->latest()->limit(20)->get();

        $contribs = Contribution::query()
            ->whereIn('study_group_id', $groupIds)
            ->when(method_exists(Contribution::class, 'search'),
                fn($qq)=>$qq->search($q),
                fn($qq)=>$qq->where('title','like',"%{$q}%"))
            ->with(['user:id,name','studyGroup:id,name'])
            ->latest()->limit(20)->get();

        return view('search.index', compact('q','groups','materials','tasks','contribs'));
    }

}
