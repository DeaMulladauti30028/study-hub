@extends('layouts.app')

@section('content')
@php
  $myGroups         = collect($myGroups ?? []);
  $dueSoonTasks     = collect($dueSoonTasks ?? []);
  $upcomingSessions = collect($upcomingSessions ?? []);
  $recentActivity   = collect($recentActivity ?? []);

  $hasGroupsIndex         = Route::has('groups.index');
  $hasGroupsShow          = Route::has('groups.show');
  $hasGroupsTasksIndex    = Route::has('groups.tasks.index');
  $hasGroupsTasksToggle   = Route::has('groups.tasks.toggle');
  $hasGroupsSessionsIndex = Route::has('groups.sessions.index');
@endphp

{{-- Hero: Universal search + quick action --}}
<section class="mb-6">
  <div class="rounded-2xl bg-white border border-gray-200 shadow-sm p-4 sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
      <form action="{{ route('search.index') }}" method="GET" class="flex-1">
        <label class="relative block">
          <input name="q" type="search" autocomplete="off"
                 placeholder="Search groups, tasks, sessions, materials…"
                 class="w-full rounded-xl border border-gray-300/80 bg-white py-3 ps-11 pe-10 text-base placeholder:text-gray-400 shadow-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" />
          <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.478 9.79l3.116 3.116a.75.75 0 1 0 1.06-1.06l-3.116-3.116A5.5 5.5 0 0 0 9 3.5Zm-4 5.5a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd" />
          </svg>
        </label>
      </form>

      {{-- Quick action: Create group --}}
      @if ($hasGroupsIndex)
        <a href="{{ route('groups.create') }}"
           class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
          + Create group
        </a>
      @endif
    </div>
  </div>
</section>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
  {{-- Left column (2/3) --}}
  <div class="md:col-span-2 space-y-6">

    {{-- Your Groups (accent bar + micro progress) --}}
    <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
      <div class="p-4 sm:p-6">
        <header class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold tracking-tight text-gray-900">Your Groups</h2>
          @if ($hasGroupsIndex)
            <a href="{{ route('groups.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">View all</a>
          @endif
        </header>

        @if ($myGroups->count())
          <div class="divide-y divide-gray-100">
            @foreach ($myGroups as $group)
              @php
                $groupUrl = $hasGroupsShow ? route('groups.show', $group) : '#';
                $initial  = strtoupper(mb_substr($group->name ?? 'G', 0, 1));
                $next     = optional($group->sessions->first());
                $progress = isset($group->progress_pct) ? max(0, min(100, (int)$group->progress_pct)) : null; // optional

                // Categories: show up to 2 names with +N overflow
                $cats = ($group->categories ?? collect())->pluck('name')->take(2);
                $catOverflow = max(0, ($group->categories?->count() ?? 0) - 2);
              @endphp
              <a href="{{ $groupUrl }}" class="block group">
                <div class="flex items-center gap-4 py-3">
                  <div class="h-10 w-10 rounded-xl bg-emerald-600/10 flex items-center justify-center text-emerald-700 font-semibold">{{ $initial }}</div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                      <p class="font-medium text-gray-900 truncate">{{ $group->name }}</p>
                      @if($next && $next->starts_at)
                        <span class="text-xs text-gray-500 shrink-0">Next · {{ ($next->starts_at instanceof \Carbon\CarbonInterface) ? $next->starts_at->format('M d H:i') : \Carbon\Carbon::parse($next->starts_at)->format('M d H:i') }}</span>
                      @endif
                    </div>

                    {{-- Replaced course title with categories summary --}}
                    @if($cats->isNotEmpty())
                      <p class="text-sm text-gray-500 truncate">
                        {{ $cats->join(' · ') }}@if($catOverflow > 0) +{{ $catOverflow }} @endif
                      </p>
                    @else
                      <p class="text-sm text-gray-400">General</p>
                    @endif

                    @if(!is_null($progress))
                      <div class="mt-2 h-1.5 w-full rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $progress }}%"></div>
                      </div>
                    @endif
                  </div>
                  <span class="ms-auto text-emerald-700/80 rounded-lg p-1.5 transition-transform duration-200 group-hover:translate-x-0.5">➔</span>
                </div>
              </a>
            @endforeach
          </div>
        @else
          <div class="text-center py-10">
            <div class="mx-auto h-10 w-10 rounded-full bg-yellow-400/20 flex items-center justify-center text-yellow-500 mb-3">★</div>
            <h3 class="font-semibold text-gray-900">You’re not in any groups yet</h3>
            <p class="text-sm text-gray-600 mt-1">Create or join a group to get started.</p>
            <a href="{{ route('groups.create') }}" class="inline-flex mt-4 items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700">Create group</a>
          </div>
        @endif
      </div>
    </section>

    {{-- Recent Activity (materials + contributions + announcements) --}}
    <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
      <div class="p-4 sm:p-6">
        <header class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold tracking-tight text-gray-900">Recent Activity</h2>
          @if ($hasGroupsIndex)
            <a href="{{ route('groups.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">Browse groups</a>
          @endif
        </header>

        @if ($recentActivity->count())
          <div class="relative">
            <div class="absolute left-6 top-0 bottom-0 w-px bg-gray-100" aria-hidden="true"></div>
            <ul class="space-y-1">
              @foreach ($recentActivity as $item)
                @php
                  $isAnnouncement = ($item['badge'] ?? null) === 'Announcement';
                  $dot = $isAnnouncement ? 'bg-yellow-400' : 'bg-emerald-500';
                @endphp
                <li>
                  <a href="{{ $item['url'] ?? '#' }}" class="relative flex items-start gap-3 py-3 px-3 -mx-3 rounded-xl hover:bg-gray-50">
                    <span class="absolute left-5 mt-2 h-2.5 w-2.5 rounded-full {{ $dot }} ring-2 ring-white"></span>
                    <div class="pl-6 flex-1 min-w-0">
                      <p class="text-sm text-gray-800 truncate">
                        <span class="font-medium">{{ $item['title'] }}</span>
                        <span class="text-gray-500">in</span>
                        <span class="text-gray-700">{{ $item['group_name'] ?? '—' }}</span>
                      </p>
                      <div class="flex items-center gap-2 mt-1">
                        @if (!empty($item['badge']))
                          <span class="inline-flex items-center rounded-full {{ $isAnnouncement ? 'bg-yellow-400/20 text-yellow-700' : 'bg-emerald-500/10 text-emerald-700' }} px-2 py-0.5 text-xs font-medium">
                            {{ $item['badge'] }}
                          </span>
                        @endif
                        @if (!empty($item['time']))
                          <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($item['time'])->diffForHumans() }}</span>
                        @endif
                      </div>
                    </div>
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        @else
          <div class="py-10 text-center text-sm text-gray-600">No activity yet. Post a contribution or upload a file to get things moving.</div>
        @endif
      </div>
    </section>

  </div>

  {{-- Right column (1/3) --}}
  <div class="space-y-6">

    {{-- Deadlines (next 7 days) --}}
    <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
      <div class="p-4 sm:p-6">
        <header class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold tracking-tight text-gray-900">Deadlines (next 7 days)</h2>
          @if ($hasGroupsIndex)
            <a href="{{ route('groups.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">All groups</a>
          @endif
        </header>

        @if ($dueSoonTasks->count())
          <div class="space-y-3">
            @foreach ($dueSoonTasks as $t)
              @php
                $dueTs = $t->due_at ? ($t->due_at instanceof \Carbon\CarbonInterface ? $t->due_at->getTimestamp() : @strtotime($t->due_at)) : null;
                $status = 'upcoming';
                if ($dueTs && $dueTs < time()) $status = 'overdue';
                elseif ($dueTs && $dueTs <= time() + 3*24*3600) $status = 'due_soon';

                $stripe = [
                  'overdue'  => 'border-red-500/70 bg-red-500/5',
                  'due_soon' => 'border-yellow-400/70 bg-yellow-400/5',
                  'upcoming' => 'border-emerald-500/70 bg-emerald-500/5',
                ][$status];

                $groupTasksUrl = $hasGroupsTasksIndex
                  ? route('groups.tasks.index', $t->study_group_id)
                  : ($hasGroupsShow ? route('groups.show', $t->study_group_id) : '#');

                $toggleUrl = $hasGroupsTasksToggle ? route('groups.tasks.toggle', [$t->study_group_id, $t->id]) : '#';
              @endphp

              <div class="relative -mx-3 rounded-xl px-3 py-3 hover:bg-gray-50">
                <div class="absolute inset-y-0 left-0 w-1 rounded-l-xl border-l-2 {{ $stripe }}" aria-hidden="true"></div>
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <a href="{{ $groupTasksUrl }}" class="text-sm font-medium text-gray-900 truncate hover:underline">{{ $t->title }}</a>
                    <p class="text-xs text-gray-500">
                      @if ($dueTs) Due {{ \Carbon\Carbon::createFromTimestamp($dueTs)->diffForHumans() }} @endif
                      @if (!empty($t->studyGroup?->name)) • {{ $t->studyGroup->name }} @endif
                    </p>
                  </div>
                  @if ($hasGroupsTasksToggle)
                    <form method="POST" action="{{ $toggleUrl }}" class="ms-auto">
                      @csrf
                      <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        Mark done
                      </button>
                    </form>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @else
          <div class="text-center py-8 text-sm text-gray-600">No deadlines this week.</div>
        @endif
      </div>
    </section>

    {{-- Next Sessions --}}
    <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
      <div class="p-4 sm:p-6">
        <header class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold tracking-tight text-gray-900">Next Sessions</h2>
          @if ($hasGroupsIndex)
            <a href="{{ route('groups.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">All groups</a>
          @endif
        </header>

        @if ($upcomingSessions->count())
          <div class="space-y-3">
            @foreach ($upcomingSessions as $s)
              @php
                $ts = !empty($s->starts_at)
                  ? ($s->starts_at instanceof \Carbon\CarbonInterface ? $s->starts_at->getTimestamp() : @strtotime($s->starts_at))
                  : null;
                $joinable = $ts ? (time() >= $ts - 600 && time() <= $ts + 600) : false;

                $groupSessionsUrl = $hasGroupsSessionsIndex
                  ? route('groups.sessions.index', $s->study_group_id)
                  : ($hasGroupsShow ? route('groups.show', $s->study_group_id) : '#');

                $primaryUrl = !empty($s->video_url) ? $s->video_url : $groupSessionsUrl;
              @endphp

              <div class="relative -mx-3 rounded-xl px-3 py-3 {{ $joinable ? 'bg-emerald-50/60 ring-1 ring-emerald-200' : 'hover:bg-gray-50' }}">
                <div class="flex items-center gap-3">
                  <div class="h-11 w-11 rounded-xl bg-white ring-1 ring-emerald-200/60 flex flex-col items-center justify-center text-[10px] font-semibold text-emerald-700">
                    <span>{{ $ts ? strtoupper(date('M', $ts)) : '--' }}</span>
                    <span class="text-base leading-none -mt-0.5">{{ $ts ? date('d', $ts) : '--' }}</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 truncate">{{ $s->title ?? 'Group Session' }}</p>
                    <p class="text-xs text-gray-500">
                      {{ $ts ? date('H:i', $ts) : '' }}
                      @if (!empty($s->duration_minutes)) • {{ $s->duration_minutes }} min @endif
                      @if (!empty($s->studyGroup?->name)) • {{ $s->studyGroup->name }} @endif
                    </p>
                  </div>
                  <a href="{{ $primaryUrl }}" @if(!empty($s->video_url)) target="_blank" rel="noopener" @endif
                     class="rounded-xl px-3 py-1.5 text-xs font-semibold {{ $joinable ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'text-emerald-700 hover:bg-emerald-50' }}">
                    {{ $joinable ? 'Join' : 'Details' }}
                  </a>
                </div>
              </div>
            @endforeach
          </div>
        @else
          <div class="text-center py-8 text-sm text-gray-600">No upcoming sessions.</div>
        @endif
      </div>
    </section>

  </div>
</div>
@endsection