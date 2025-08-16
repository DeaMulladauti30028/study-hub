@props(['group', 'type', 'id'])

@can('create', [\App\Models\Report::class, $group])
<form method="POST" action="{{ route('groups.reports.store', $group) }}" class="inline">
    @csrf
    <input type="hidden" name="reportable_type" value="{{ $type }}">
    <input type="hidden" name="reportable_id" value="{{ $id }}">
    <button type="submit" class="text-xs underline">Report</button>
</form>
@endcan
