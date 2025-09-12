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
}
