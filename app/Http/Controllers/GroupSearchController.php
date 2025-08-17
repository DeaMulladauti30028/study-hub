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
        // simple membership gate — reuse your contribution create gate
        $this->authorize('create', [Contribution::class, $group]);

        $q = trim((string) $request->query('q', ''));
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';

        $contribs = collect();
        $materials = collect();

        if ($q !== '') {
            $contribs = Contribution::query()
                ->where('study_group_id', $group->id)
                ->where(function ($sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('content', 'like', $like);
                })
                ->with('user:id,name')
                ->withCount(['helpfuls', 'comments'])
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();

            $materials = GroupMaterial::query()
                ->where('study_group_id', $group->id)
                ->where(function ($sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('mime_type', 'like', $like);
                })
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();
        }

        return view('groups.search.index', [
            'group'     => $group,
            'q'         => $q,
            'contribs'  => $contribs,
            'materials' => $materials,
        ]);
    }
}
