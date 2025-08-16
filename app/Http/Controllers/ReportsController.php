<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\StudyGroup;
use App\Models\Contribution;
use App\Models\ContributionComment;
use App\Models\GroupMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Staff-only list (moderation queue) for a group.
     * GET /groups/{group}/reports
     */
    public function index(StudyGroup $group, Request $request)
    {
        $this->authorize('viewAny', [Report::class, $group]);

        // Optional filters for later expansion
        $status = $request->string('status')->toString();
        $type   = $request->string('type')->toString(); // e.g. "contribution", "comment", "material"

        $reports = Report::query()
            ->forGroup($group->id)
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($type, function ($q) use ($type) {
                $map = [
                    'contribution' => Contribution::class,
                    'comment'      => ContributionComment::class,
                    'material'     => GroupMaterial::class,
                ];
                if (isset($map[$type])) {
                    $q->where('reportable_type', $map[$type]);
                }
            })
            ->with(['reporter', 'reportable'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('groups.reports.index', [
            'group'   => $group,
            'reports' => $reports,
            'filters' => ['status' => $status, 'type' => $type],
        ]);
    }

    /**
     * Create a new report (group member).
     * POST /groups/{group}/reports
     *
     * Expects:
     * - reportable_type: "contribution" | "comment" | "material"
     * - reportable_id: integer
     * - reason: optional short string (e.g., "spam", "offensive")
     *
     * Returns back() with flash.
     */
    public function store(StudyGroup $group, Request $request)
    {
        $this->authorize('create', [Report::class, $group]);

        $data = $request->validate([
            'reportable_type' => 'required|string|in:contribution,comment,material',
            'reportable_id'   => 'required|integer|min:1',
            'reason'          => 'nullable|string|max:50',
        ]);

        // Resolve the morph target class
        $targetClass = $this->resolveReportableClass($data['reportable_type']);

        // Load the record
        $target = $targetClass::query()->findOrFail($data['reportable_id']);

        // Sanity: ensure the target belongs to THIS group
        $this->assertBelongsToGroup($target, $group);

        // Prevent duplicates by same user on same item
        // Aligns with the unique index in migration
        $report = Report::firstOrCreate(
            [
                'reporter_id'     => Auth::id(),
                'reportable_type' => $targetClass,
                'reportable_id'   => $target->getKey(),
            ],
            [
                'study_group_id'  => $group->id,
                'reason'          => $data['reason'] ?? null,
                'status'          => 'open',
            ]
        );

        // If it already existed, optionally update reason (but keep status)
        if (!$report->wasRecentlyCreated && !empty($data['reason'])) {
            $report->update(['reason' => $data['reason']]);
        }

        return back()->with('status', 'Thanks—your report was submitted to the moderators.');
    }

    /**
     * Staff-only view of a single report.
     * GET /groups/{group}/reports/{report}
     */
    public function show(StudyGroup $group, Report $report)
    {
        // Group-scope check
        abort_unless($report->study_group_id === $group->id, 404);

        $this->authorize('view', $report);

        $report->load(['reporter', 'reportable']);

        return view('groups.reports.show', [
            'group'  => $group,
            'report' => $report,
        ]);
    }

    /**
     * Helper: resolve short type to fully-qualified class name.
     */
    protected function resolveReportableClass(string $short): string
    {
        return match ($short) {
            'contribution' => Contribution::class,
            'comment'      => ContributionComment::class,
            'material'     => GroupMaterial::class,
            default        => abort(422, 'Unsupported reportable type.'),
        };
    }

    /**
     * Helper: assert the target model belongs to the given group.
     * Assumes each target model has a study_group_id or equivalent relationship.
     */
    protected function assertBelongsToGroup($target, StudyGroup $group): void
    {
        // Try a direct column first
        $targetGroupId = $target->study_group_id ?? null;

        // Fallbacks for models that expose group via relation
        if (!$targetGroupId && method_exists($target, 'group')) {
            $targetGroupId = optional($target->group)->id;
        }

        // If ContributionComment stores only contribution_id, walk up
        if (!$targetGroupId && $target instanceof ContributionComment) {
            $targetGroupId = optional($target->contribution->group ?? null)->id;
        }

        abort_unless((int) $targetGroupId === (int) $group->id, 404);
    }

    public function dismiss(StudyGroup $group, Report $report, Request $request)
{
    abort_unless($report->study_group_id === $group->id, 404);
    $this->authorize('update', $report);

    $data = $request->validate([
        'note' => 'nullable|string|max:255',
    ]);

    $report->update([
        'status'         => 'dismissed',
        'handled_by'     => Auth::id(),
        'handled_at'     => now(),
        'moderator_note' => $data['note'] ?? null,
    ]);

    return back()->with('status', 'Report dismissed.');
}

public function takeAction(StudyGroup $group, Report $report, Request $request)
{
    abort_unless($report->study_group_id === $group->id, 404);
    $this->authorize('update', $report);

    $data = $request->validate([
        'note'       => 'nullable|string|max:255',
        'delete_item'=> 'nullable|boolean', // optional: delete the reported item
    ]);

    // Optional: perform moderation on the underlying item (soft/hard delete)
    if (!empty($data['delete_item']) && $report->reportable) {
        // You can choose softDelete if models use SoftDeletes
        try {
            $report->reportable->delete();
        } catch (\Throwable $e) {
            // ignore if not deletable
        }
    }

    $report->update([
        'status'         => 'action_taken',
        'handled_by'     => Auth::id(),
        'handled_at'     => now(),
        'moderator_note' => $data['note'] ?? null,
    ]);

    return back()->with('status', 'Action recorded.');
}
}
