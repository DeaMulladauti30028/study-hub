<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Report • {{ $group->name }}
            </h2>
            <div class="text-xs">
                <a href="{{ route('groups.reports.index', $group) }}" class="underline">Back to queue</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="p-4 border rounded bg-white dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    @php
                        $typeLabel = match ($report->reportable_type) {
                            \App\Models\Contribution::class => 'Contribution',
                            \App\Models\ContributionComment::class => 'Comment',
                            \App\Models\GroupMaterial::class => 'Material',
                            default => class_basename($report->reportable_type),
                        };
                        $statusClasses = [
                            'open' => 'bg-yellow-100 text-yellow-800',
                            'dismissed' => 'bg-gray-100 text-gray-800',
                            'action_taken' => 'bg-green-100 text-green-800',
                        ];
                        $statusClass = $statusClasses[$report->status] ?? 'bg-gray-100 text-gray-800';
                    @endphp
                    <div class="flex items-center gap-2">
                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800">{{ $typeLabel }}</span>
                        <span class="text-xs px-2 py-0.5 rounded {{ $statusClass }}">{{ ucfirst(str_replace('_',' ',$report->status)) }}</span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $report->created_at?->format('Y-m-d H:i') }}
                    </div>
                </div>

                <div class="mt-3 text-sm">
                    <div class="text-gray-700 dark:text-gray-200">
                        @if ($report->reportable)
                            @if ($report->reportable instanceof \App\Models\Contribution)
                                <div class="mb-2"><strong>Title:</strong> {{ $report->reportable->title ?? '—' }}</div>
                                <div class="mb-2"><strong>Snippet:</strong> {{ \Illuminate\Support\Str::limit($report->reportable->content ?? '', 200) }}</div>
                                <a class="text-xs underline" href="{{ route('groups.contributions.show', [$group, $report->reportable]) }}">View item</a>
                            @elseif ($report->reportable instanceof \App\Models\ContributionComment)
                                <div class="mb-2"><strong>Comment:</strong> {{ \Illuminate\Support\Str::limit($report->reportable->content ?? '', 200) }}</div>
                                @if ($report->reportable->contribution ?? null)
                                    <a class="text-xs underline" href="{{ route('groups.contributions.show', [$group, $report->reportable->contribution]) }}">View parent contribution</a>
                                @endif
                            @elseif ($report->reportable instanceof \App\Models\GroupMaterial)
                                <div class="mb-2"><strong>Material:</strong> {{ $report->reportable->title ?? 'Untitled' }}</div>
                                <div class="mb-2 text-xs">{{ $report->reportable->mime_type ?? '' }}</div>
                                <a class="text-xs underline" href="{{ route('groups.materials.index', $group) }}">Go to materials</a>
                            @else
                                <em>Item not available.</em>
                            @endif
                        @else
                            <em>Item not available (it may have been removed).</em>
                        @endif
                    </div>

                    <div class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        Reported by <strong>{{ $report->reporter->name ?? 'User #'.$report->reporter_id }}</strong>
                        @if ($report->reason)
                            • Reason: <em>{{ $report->reason }}</em>
                        @endif
                    </div>
                </div>
            </div>

            @can('update', $report)
            <div class="p-4 border rounded bg-white dark:bg-gray-900">
                <form method="POST" action="{{ route('groups.reports.action', [$group, $report]) }}" class="inline-flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="delete_item" value="0">
                    <input type="text" name="note" class="border rounded px-2 py-1 text-sm" placeholder="Moderator note (optional)">
                    <button type="submit" class="px-3 py-1 border rounded text-sm"
                        onclick="return confirm('Mark as Action taken?')">
                        Mark Action Taken
                    </button>
                </form>

                <form method="POST" action="{{ route('groups.reports.action', [$group, $report]) }}" class="inline-flex items-center gap-2 ml-3">
                    @csrf
                    <input type="hidden" name="delete_item" value="1">
                    <input type="text" name="note" class="border rounded px-2 py-1 text-sm" placeholder="Note (deleting item)">
                    <button type="submit" class="px-3 py-1 border rounded text-sm text-red-700"
                        onclick="return confirm('Delete the reported item and mark Action taken? This cannot be undone.')">
                        Delete Item & Mark
                    </button>
                </form>

                <form method="POST" action="{{ route('groups.reports.dismiss', [$group, $report]) }}" class="inline-flex items-center gap-2 ml-3">
                    @csrf
                    <input type="text" name="note" class="border rounded px-2 py-1 text-sm" placeholder="Dismiss note (optional)">
                    <button type="submit" class="px-3 py-1 border rounded text-sm"
                        onclick="return confirm('Dismiss this report?')">
                        Dismiss
                    </button>
                </form>
            </div>
            @endcan

        </div>
    </div>
</x-app-layout>
