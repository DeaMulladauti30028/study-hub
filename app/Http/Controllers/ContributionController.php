<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\StudyGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Support\TagService;

class ContributionController extends Controller
{
    // GET /groups/{group}/contributions
    public function index(Request $request, StudyGroup $group)
    {
        // Gate (use viewAny if you have it; create also works if that’s your convention)
        $this->authorize('create', [Contribution::class, $group]);
        // $this->authorize('viewAny', [Contribution::class, $group]); // alternative

        // Inputs
        $q      = $request->string('q')->toString();         // free-text (title/content/tags)
        $tag    = $request->string('tag')->toString();       // tag slug
        $filter = $request->string('filter')->toString();    // "", "accepted", "mine"
        $sort   = $request->string('sort')->toString();      // "newest", "helpful", "oldest"

        // Whitelists / defaults
        $filter = in_array($filter, ['accepted','mine'], true) ? $filter : '';
        $sort   = in_array($sort,   ['newest','helpful','oldest'], true) ? $sort : 'newest';

        // Base query
        $query = Contribution::query()
            ->where('study_group_id', $group->id)
            ->search($q)                          // title + content + tags
            ->when($tag, fn($qb) => $qb->withTag($tag))
            ->when($filter === 'accepted', fn($qb) => $qb->whereNotNull('accepted_at'))
            ->when($filter === 'mine',     fn($qb) => $qb->where('user_id', $request->user()->id))
            ->with(['user:id,name', 'tags:id,name,slug'])
            ->withCount(['helpfuls', 'comments']);

        // Sorting
        $query = match ($sort) {
            'helpful' => $query->orderByDesc('helpfuls_count')->orderByDesc('id'),
            'oldest'  => $query->orderBy('id', 'asc'),
            default   => $query->orderByDesc('id'), // newest
        };

        // Paginate
        $items = $query->paginate(15)->withQueryString();

        return view('groups.contributions.index', compact('group', 'items', 'q', 'tag', 'filter', 'sort'));
    }



    // GET /groups/{group}/contributions/create
    public function create(StudyGroup $group)
    {
        $this->authorize('create', [Contribution::class, $group]);
        return view('groups.contributions.create', compact('group'));
    }

    // POST /groups/{group}/contributions
    public function store(Request $request, StudyGroup $group)
    {
        $this->authorize('create', [Contribution::class, $group]);

        // Validate FIRST
        $request->validate([
            'title'      => ['required','string','max:255'],
            'content'    => ['nullable','string'],
            'file'       => ['nullable','file'],
            'tags'       => ['sometimes','array','max:20'],
            'tags.*'     => ['string','min:1','max:80'],
            'tags_csv'   => ['sometimes','string','max:500'],
        ]);

        // Handle file upload
        $path = null;
        $mime = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('contributions', 'private');
            $mime = $request->file('file')->getMimeType();
        }

        // Create contribution
        $contribution = Contribution::create([
            'study_group_id' => $group->id,
            'user_id'        => $request->user()->id,
            'title'          => (string) $request->string('title'),
            'content'        => $request->input('content'),
            'file_path'      => $path,
            'mime_type'      => $mime,
        ]);

        // Parse tags (supports tags[] or tags_csv)
        $tags = $request->has('tags')
            ? (array) $request->input('tags')
            : collect(explode(',', (string) $request->input('tags_csv')))
                ->map(fn($s) => trim($s))->filter()->values()->all();

        TagService::sync($contribution, $tags);

        return redirect()
            ->route('groups.contributions.show', [$group, $contribution])
            ->with('status', 'Contribution posted!');
    }

    // GET /groups/{group}/contributions/{contribution}
    public function show(StudyGroup $group, Contribution $contribution)
    {
        abort_unless((int)$contribution->study_group_id === (int)$group->id, 404);
        $this->authorize('view', $contribution);

        $contribution->load([
            'user:id,name',
            'comments' => fn ($q) => $q->latest(),
            'comments.user:id,name',
            'tags:id,name,slug',
        ]);

        $hasHelpful = $contribution->helpfuls()
            ->whereKey(auth()->id())
            ->exists();

        return view('groups.contributions.show', [
            'group'        => $group,
            'contribution' => $contribution,
            'hasHelpful'   => $hasHelpful,
        ]);
    }

    // GET /groups/{group}/contributions/{contribution}/file
    public function file(StudyGroup $group, Contribution $contribution)
    {
        abort_unless($contribution->study_group_id === $group->id, 404);
        $this->authorize('view', $contribution);
        abort_unless($contribution->file_path, 404);

        $absPath  = Storage::disk('private')->path($contribution->file_path);
        $filename = basename($absPath);

        $inlineable = $contribution->mime_type && (
            str_starts_with($contribution->mime_type, 'image/')
            || $contribution->mime_type === 'application/pdf'
        );

        if ($inlineable) {
            return response()->file($absPath, [
                'Content-Type'        => $contribution->mime_type ?? 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        }

        return response()->download($absPath, $filename);
    }

    // GET /groups/{group}/contributions/{contribution}/edit
    public function edit(StudyGroup $group, Contribution $contribution)
    {
        abort_unless($contribution->study_group_id === $group->id, 404);
        $this->authorize('update', $contribution);

        return view('groups.contributions.edit', compact('group', 'contribution'));
    }

    // PUT /groups/{group}/contributions/{contribution}
    public function update(Request $request, StudyGroup $group, Contribution $contribution)
    {
        abort_unless($contribution->study_group_id === $group->id, 404);
        $this->authorize('update', $contribution);

        // Validate FIRST
        $request->validate([
            'title'      => ['required','string','max:255'],
            'content'    => ['nullable','string'],
            'file'       => ['nullable','file'],
            'tags'       => ['sometimes','array','max:20'],
            'tags.*'     => ['string','min:1','max:80'],
            'tags_csv'   => ['sometimes','string','max:500'],
        ]);

        $wasEdited = false;

        // Title/content
        $newTitle   = (string) $request->string('title');
        $newContent = $request->input('content');
        if ($newTitle !== $contribution->title || $newContent !== $contribution->content) {
            $wasEdited = true;
        }

        // File replacement
        if ($request->hasFile('file')) {
            if ($contribution->file_path) {
                Storage::disk('private')->delete($contribution->file_path);
            }
            $path = $request->file('file')->store('contributions', 'private');
            $mime = $request->file('file')->getMimeType();

            $contribution->file_path = $path;
            $contribution->mime_type = $mime;
            $wasEdited = true;
        }

        // Save
        $contribution->title   = $newTitle;
        $contribution->content = $newContent;
        if ($wasEdited) {
            $contribution->is_edited = true;
        }
        $contribution->save();

        // Parse + sync tags
        $tags = $request->has('tags')
            ? (array) $request->input('tags')
            : collect(explode(',', (string) $request->input('tags_csv')))
                ->map(fn($s) => trim($s))->filter()->values()->all();

        TagService::sync($contribution, $tags);

        return redirect()
            ->route('groups.contributions.show', [$group, $contribution])
            ->with('status', 'Contribution updated.');
    }

    // DELETE /groups/{group}/contributions/{contribution}
    public function destroy(StudyGroup $group, Contribution $contribution)
    {
        abort_unless($contribution->study_group_id === $group->id, 404);
        $this->authorize('delete', $contribution);

        if ($contribution->file_path) {
            Storage::disk('private')->delete($contribution->file_path);
        }
        $contribution->delete();

        return redirect()
            ->route('groups.contributions.index', $group)
            ->with('status', 'Contribution removed.');
    }

    public function toggleHelpful(StudyGroup $group, Contribution $contribution)
    {
        abort_unless($contribution->study_group_id === $group->id, 404);
        $this->authorize('view', $contribution);

        if (auth()->id() === $contribution->user_id) {
            abort(403, 'Authors cannot mark their own contribution as helpful.');
        }

        $already = $contribution->helpfuls()->whereKey(auth()->id())->exists();

        if ($already) {
            $contribution->helpfuls()->detach(auth()->id());
            $msg = 'Removed your helpful mark.';
        } else {
            $contribution->helpfuls()->attach(auth()->id());
            $msg = 'Marked as helpful.';
        }

        return back()->with('status', $msg);
    }

    public function toggleEndorse(StudyGroup $group, Contribution $contribution)
    {
        abort_unless($contribution->study_group_id === $group->id, 404);
        $this->authorize('endorse', $contribution);

        if (auth()->id() === $contribution->user_id) {
            abort(403, 'Authors cannot endorse their own contribution.');
        }

        if ($contribution->is_accepted) {
            $contribution->is_accepted = false;
            $contribution->accepted_by = null;
            $contribution->accepted_at = null;
            $msg = 'Endorsement removed.';
        } else {
            $contribution->is_accepted = true;
            $contribution->accepted_by = auth()->id();
            $contribution->accepted_at = now();
            $msg = 'Contribution endorsed.';
        }

        $contribution->save();

        return back()->with('status', $msg);
    }
}

