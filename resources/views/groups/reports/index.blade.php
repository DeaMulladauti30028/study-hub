<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Moderation — {{ $group->name }}
            </h2>
            @can('viewAny', [\App\Models\Report::class, $group])
                <span class="text-xs px-2 py-1 rounded bg-gray-100 dark:bg-gray-800">
                    Staff view
                </span>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            {{-- Filters --}}
            <form method="GET" class="flex flex-wrap gap-3 text-sm items-end">
                <div>
                    <label class="block mb-1">Status</label>
                    @php $s = $filters['status'] ?? ''; @endphp
                    <select name="status" class="border rounded px-2 py-1">
                        <option value="">All</option>
                        <option value="open" @selected($s==='open')>Open</option>
                        <option value="dismissed" @selected($s==='dismissed')>Dismissed</option>
                        <option value="action_taken" @selected($s==='action_taken')>Action taken</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1">Type</label>
                    @php $t = $filters['type'] ?? ''; @endphp
                    <select name="type" class="border rounded px-2 py-1">
                        <option value="">All</option>
                        <option value="contribution" @selected($t==='contribution')>Contribution</option>
                        <option value="comment" @selected($t==='comment')>Comment</option>
                        <option value="material" @selected($t==='material')>Material</option>
                    </select>
                </div>
                <button class="px-3 py-2 border rounded">Filter</button>
            </form>

            {{-- Empty state --}}
            @if ($reports->isEmpty())
                <div class="p-6 border rounded text-center text-sm text-gray-600 dark:text-gray-300">
                    No reports found for these filters.
                </div>
            @endif

            {{-- Reports list --}}
            <div class="space-y-3">
                @foreach ($reports as $r)
                    @php
                        $typeLabel = match ($r->reportable_type) {
                            \App\Models\Contribution::class => 'Contribution',
                            \App\Models\ContributionComment::class => 'Comment',
                            \App\Models\GroupMaterial::class => 'Material',
                            default => class_basename($r->reportable_type),
                        };
                        $statusClasses = [
                            'open' => 'bg-yellow-100 text-yellow-800',
                            'dismissed' => 'bg-gray-100 text-gray-800',
                            'action_taken' => 'bg-green-100 text-green-800',
                        ];
                        $statusClass = $statusClasses[$r->status] ?? 'bg-gray-100 text-gray-800';

                        $preview = '';
                        if ($r->relationLoaded('reportable') && $r->reportable) {
                            if ($r->reportable instanceof \App\Models\Contribution) {
                                $preview = \Illuminate\Support\Str::limit($r->reportable->title ?? $r->reportable->content ?? '', 120);
                            } elseif ($r->reportable instanceof \App\Models\ContributionComment) {
                                $preview = \Illuminate\Support\Str::limit($r->reportable->content ?? '', 120);
                            } elseif ($r->reportable instanceof \App\Models\GroupMaterial) {
                                $preview = \Illuminate\Support\Str::limit(($r->reportable->title ?? 'Untitled material').($r->reportable->mime_type ? ' • '.$r->reportable->mime_type : ''), 120);
                            }
                        }
                    @endphp

                    <div class="p-4 border rounded bg-white dark:bg-gray-900">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800">{{ $typeLabel }}</span>
                                <span class="text-xs px-2 py-0.5 rounded {{ $statusClass }}">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span>
                            </div>
                            <a href="{{ route('groups.reports.show', [$group, $r]) }}" class="text-xs underline">Open</a>
                        </div>

                        <div class="mt-3 text-sm">
                            <div class="text-gray-700 dark:text-gray-200">
                                {{ $preview ?: '—' }}
                            </div>

                            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Reported by <strong>{{ $r->reporter->name ?? 'User #'.$r->reporter_id }}</strong>
                                • {{ $r->created_at?->diffForHumans() }}
                                @if($r->reason)
                                    • Reason: <em>{{ $r->reason }}</em>
                                @endif
                            </div>
                        </div>
                    </div>

                    <x-report-actions :group="$group" :report="$r" />

                @endforeach
            </div>

            {{-- Pagination --}}
            <div>
                {{ $reports->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
