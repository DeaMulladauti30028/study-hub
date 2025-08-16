@props(['group', 'report'])

@can('update', $report)
<div class="mt-3 text-xs flex flex-wrap items-center gap-2">
    @if($report->status === 'open')
        <form method="POST" action="{{ route('groups.reports.action', [$group, $report]) }}">
            @csrf
            <input type="hidden" name="delete_item" value="0">
            <button type="submit" class="px-2 py-1 border rounded"
                    onclick="return confirm('Mark this report as Action taken?')">
                Mark Action Taken
            </button>
        </form>

        <form method="POST" action="{{ route('groups.reports.action', [$group, $report]) }}">
            @csrf
            <input type="hidden" name="delete_item" value="1">
            <button type="submit" class="px-2 py-1 border rounded text-red-700"
                    onclick="return confirm('Delete the reported item and mark Action taken? This cannot be undone.')">
                Delete Item & Mark
            </button>
        </form>

        <form method="POST" action="{{ route('groups.reports.dismiss', [$group, $report]) }}">
            @csrf
            <button type="submit" class="px-2 py-1 border rounded"
                    onclick="return confirm('Dismiss this report?')">
                Dismiss
            </button>
        </form>
    @else
        <span class="px-2 py-1 rounded bg-gray-100 dark:bg-gray-800">
            Handled {{ $report->handled_at?->diffForHumans() }}
        </span>
        @if($report->moderator_note)
            <span class="px-2 py-1 rounded bg-gray-50 dark:bg-gray-900">
                Note: {{ \Illuminate\Support\Str::limit($report->moderator_note, 80) }}
            </span>
        @endif
    @endif

    <a href="{{ route('groups.reports.show', [$group, $report]) }}" class="ml-auto underline">Details</a>
</div>
@endcan
