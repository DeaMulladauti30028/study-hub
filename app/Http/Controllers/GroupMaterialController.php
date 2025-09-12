<?php

namespace App\Http\Controllers;

use App\Models\{StudyGroup, GroupMaterial};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Support\TagService;

class GroupMaterialController extends Controller
{
    use AuthorizesRequests;

    // List materials for a group (members only)
    public function index(Request $request, StudyGroup $group)
    {
        // Membership gate for viewing the list
        $this->authorize('viewAny', [GroupMaterial::class, $group]);

        // Inputs
        $q    = $request->string('q')->toString();       // free-text (title/mime/tags)
        $type = $request->string('type')->toString();    // image|pdf|video|slides|sheets|docs
        $tag  = $request->string('tag')->toString();     // explicit tag filter by slug
        $sort = $request->string('sort')->toString();    // new|old|title|type|size (optional)

        // Whitelist sort options; default to "new"
        $allowedSorts = ['new','old','title','type','size'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'new';
        }

        $materials = GroupMaterial::query()
            ->where('study_group_id', $group->id)
            ->search($q)                         // unified scope: title + mime + tags
            ->ofBasicType($type)                 // your type scope
            ->when($tag, fn($qb) => $qb->withTag($tag))
            ->with('tags:id,name,slug')          // eager-load tags
            // Always pin first, then apply secondary sort
            ->orderByDesc('pinned_at')
            ->when($sort === 'old',   fn($qb) => $qb->orderBy('id', 'asc'))
            ->when($sort === 'title', fn($qb) => $qb->orderBy('title'))
            ->when($sort === 'type',  fn($qb) => $qb->orderBy('mime_type'))
            ->when($sort === 'size',  fn($qb) => $qb->orderBy('file_size'))
            ->when($sort === 'new',   fn($qb) => $qb->orderByDesc('id'))
            ->distinct()                         // avoid dupes when multiple tags match
            ->paginate(15)
            ->withQueryString();

        return view('groups.materials.index', compact('group', 'materials', 'q', 'type', 'tag', 'sort'));
    }

    // Upload a file into the group's materials (members only)
    public function store(Request $request, StudyGroup $group)
    {
        $this->authorize('create', [GroupMaterial::class, $group]);

        // Validate FIRST
        $data = $request->validate([
            'title'     => ['nullable','string','max:255'],
            'file'      => ['required','file','max:40960', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,md,jpg,jpeg,png,webp,zip,7z,rar'],
            'tags'      => ['sometimes','array','max:20'],
            'tags.*'    => ['string','min:1','max:80'],
            'tags_csv'  => ['sometimes','string','max:500'],
        ]);

        $file = $request->file('file');

        // Store RELATIVE path on the private disk
        $path = $file->store("groups/{$group->id}/materials", 'private');

        $material = GroupMaterial::create([
            'study_group_id' => $group->id,
            'user_id'        => $request->user()->id,
            'title'          => $data['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path'      => $path,
            'file_size'      => $file->getSize(),
            'mime_type'      => $file->getMimeType(),
            'original_name'  => $file->getClientOriginalName(),
        ]);

        // Parse + sync tags (supports tags[] OR tags_csv)
        $tags = $request->has('tags')
            ? (array) $request->input('tags')
            : collect(explode(',', (string) $request->input('tags_csv')))
                ->map(fn($s) => trim($s))->filter()->values()->all();

        TagService::sync($material, $tags);

        return redirect()
            ->route('groups.materials.index', $group)
            ->with('status', 'Material uploaded.');
    }

    // Download (members only)
    public function download(StudyGroup $group, GroupMaterial $material)
    {
        abort_unless($material->study_group_id === $group->id, 404);
        $this->authorize('download', $material);

        return Storage::disk('private')->download(
            $material->file_path,
            $material->original_name ?? basename($material->file_path)
        );
    }

    // Delete material (members with permission)
    public function destroy(StudyGroup $group, GroupMaterial $material)
    {
        abort_if($material->study_group_id !== $group->id, 404);
        $this->authorize('delete', $material);

        if ($material->file_path) {
            Storage::disk('private')->delete($material->file_path);
        }

        $material->delete();

        return back()->with('status', 'Material deleted.');
    }

    // Inline preview (images/PDF, etc.) from private disk
    public function preview(StudyGroup $group, GroupMaterial $material)
    {
        abort_unless($material->study_group_id === $group->id, 404);
        $this->authorize('view', $material);

        $absPath = Storage::disk('private')->path($material->file_path);
        $mime = $material->mime_type ?: (mime_content_type($absPath) ?: 'application/octet-stream');

        return response()->file($absPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="'.($material->original_name ?? basename($absPath)).'"',
        ]);
    }
}
