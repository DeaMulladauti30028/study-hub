@extends('layouts.app')

@section('content')
@php
  $isMember   = auth()->user()?->studyGroups->contains($group->id) ?? false;
  $next       = $group->nextSession;
  $ts         = $next?->starts_at ? ($next->starts_at instanceof \Carbon\CarbonInterface ? $next->starts_at->getTimestamp() : @strtotime($next->starts_at)) : null;
  $joinable   = $ts ? (time() >= $ts - 600 && time() <= $ts + 600) : false;
  $membersCnt = $group->members->count();

  $hasSessionsIndex      = Route::has('groups.sessions.index');
  $hasMaterialsIndex     = Route::has('groups.materials.index');
  $hasMaterialsPreview   = Route::has('groups.materials.preview');
  $hasContribsIndex      = Route::has('groups.contributions.index');
  $hasContribsCreate     = Route::has('groups.contributions.create');
  $hasContribsShow       = Route::has('groups.contributions.show');
@endphp

<div class="max-w-5xl mx-auto space-y-6">
  {{-- Group header / summary --}}
  <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
    <div class="p-4 sm:p-6">
      <header class="flex items-start justify-between gap-4">
        <div class="min-w-0">
          <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-gray-900">{{ $group->name }}</h1>
          <div class="mt-2 flex flex-wrap items-center gap-2">
            {{-- Categories as chips --}}
            @forelse ($group->categories as $cat)
              <span class="inline-flex items-center rounded-full bg-emerald-50 text-emerald-800 px-2.5 py-0.5 text-xs font-medium ring-1 ring-emerald-200">
                {{ $cat->name }}
              </span>
            @empty
              <span class="text-sm text-gray-500">No categories</span>
            @endforelse

            {{-- Members count --}}
            <span class="ms-1 text-sm text-gray-500">· {{ $membersCnt }} member{{ $membersCnt === 1 ? '' : 's' }}</span>
          </div>
        </div>

        {{-- Join / Leave actions --}}
        <div class="shrink-0 flex items-center gap-2">
          @if ($isMember)
            <form method="POST" action="{{ route('groups.leave', $group) }}">
              @csrf
              @method('DELETE')
              <button class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                Leave group
              </button>
            </form>
          @else
            <form method="POST" action="{{ route('groups.join', $group) }}">
              @csrf
              <button class="inline-flex items-center rounded-xl bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                Join group
              </button>
            </form>
          @endif
        </div>
      </header>

      {{-- Description (optional) --}}
      @if (!empty($group->description))
        <p class="mt-3 text-sm text-gray-700">{{ $group->description }}</p>
      @endif
    </div>
  </section>

  {{-- Next session --}}
  <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
    <div class="p-4 sm:p-6">
      <header class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold tracking-tight text-gray-900">Next Session</h2>
        @if ($hasSessionsIndex)
          <a href="{{ route('groups.sessions.index', $group) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">All sessions</a>
        @endif
      </header>

      @if ($next && $ts)
        <div class="relative -mx-3 rounded-xl px-3 py-3 {{ $joinable ? 'bg-emerald-50/60 ring-1 ring-emerald-200' : 'hover:bg-gray-50' }}">
          <div class="flex items-center gap-3">
            <div class="h-11 w-11 rounded-xl bg-white ring-1 ring-emerald-200/60 flex flex-col items-center justify-center text-[10px] font-semibold text-emerald-700">
              <span>{{ strtoupper(date('M', $ts)) }}</span>
              <span class="text-base leading-none -mt-0.5">{{ date('d', $ts) }}</span>
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-900 truncate">{{ $next->title ?? 'Group Session' }}</p>
              <p class="text-xs text-gray-500">
                {{ date('H:i', $ts) }}
                @if (!empty($next->duration_minutes)) • {{ $next->duration_minutes }} min @endif
              </p>
            </div>
            @php
              $primaryUrl = !empty($next->video_url) ? $next->video_url : ($hasSessionsIndex ? route('groups.sessions.index', $group) : '#');
            @endphp
            <a href="{{ $primaryUrl }}" @if(!empty($next->video_url)) target="_blank" rel="noopener" @endif
               class="rounded-xl px-3 py-1.5 text-xs font-semibold {{ $joinable ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'text-emerald-700 hover:bg-emerald-50' }}">
              {{ $joinable ? 'Join' : 'Details' }}
            </a>
          </div>
        </div>
      @else
        <div class="text-sm text-gray-600">No scheduled session yet.</div>
      @endif
    </div>
  </section>

  {{-- Materials --}}
  <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
    <div class="p-4 sm:p-6">
      <header class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold tracking-tight text-gray-900">Materials</h2>
        <div class="flex items-center gap-3">
          @if ($hasMaterialsIndex)
            <a href="{{ route('groups.materials.index', $group) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">View all</a>
          @endif
        </div>
      </header>

      @if (!empty($materials) && $materials->count())
        <ul class="divide-y divide-gray-100">
          @foreach ($materials as $m)
            @php
              $title = $m->title ?: 'Material';
              $previewUrl = $hasMaterialsPreview ? route('groups.materials.preview', [$group->id, $m->id]) : ($hasMaterialsIndex ? route('groups.materials.index', $group) : '#');
            @endphp
            <li>
              <a href="{{ $previewUrl }}" class="flex items-center gap-3 py-3 hover:bg-gray-50 -mx-3 px-3 rounded-xl">
                <div class="h-9 w-9 rounded-lg bg-emerald-600/10 text-emerald-700 flex items-center justify-center text-sm">📄</div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ $title }}</p>
                  <p class="text-xs text-gray-500">{{ optional($m->created_at)->diffForHumans() }}</p>
                </div>
                <span class="text-emerald-700/80">➔</span>
              </a>
            </li>
          @endforeach
        </ul>
      @else
        <div class="text-sm text-gray-600">No materials yet.</div>
      @endif
    </div>
  </section>

  {{-- Contributions --}}
  <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
    <div class="p-4 sm:p-6">
      <header class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold tracking-tight text-gray-900">Contributions</h2>
        <div class="flex items-center gap-3">
          @if ($hasContribsCreate)
            <a href="{{ route('groups.contributions.create', $group) }}" class="inline-flex items-center rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
              + New contribution
            </a>
          @endif
          @if ($hasContribsIndex)
            <a href="{{ route('groups.contributions.index', $group) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">View all</a>
          @endif
        </div>
      </header>

      @if (!empty($contributions) && $contributions->count())
        <ul class="divide-y divide-gray-100">
          @foreach ($contributions as $c)
            @php
              $title = $c->title ?: 'Post';
              $showUrl = $hasContribsShow ? route('groups.contributions.show', [$group->id, $c->id]) : ($hasContribsIndex ? route('groups.contributions.index', $group) : '#');
            @endphp
            <li>
              <a href="{{ $showUrl }}" class="flex items-center gap-3 py-3 hover:bg-gray-50 -mx-3 px-3 rounded-xl">
                <div class="h-9 w-9 rounded-lg bg-emerald-600/10 text-emerald-700 flex items-center justify-center text-sm">💬</div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-900 truncate">{{ $title }}</p>
                  <p class="text-xs text-gray-500">{{ optional($c->created_at)->diffForHumans() }}</p>
                </div>
                <span class="text-emerald-700/80">➔</span>
              </a>
            </li>
          @endforeach
        </ul>
      @else
        <div class="text-sm text-gray-600">No contributions yet.</div>
      @endif
    </div>
  </section>

  {{-- Members & moderation --}}
  <section class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-600/90"></div>
    <div class="p-4 sm:p-6">
      <header class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold tracking-tight text-gray-900">
          Members ({{ $group->members->count() }})
        </h2>
      </header>

      <div class="grid gap-2">
        @foreach($group->members as $m)
          <div class="flex items-center justify-between p-2 border border-gray-100 rounded-xl">
            <div class="flex items-center gap-2 min-w-0">
              <div class="h-8 w-8 rounded-full bg-emerald-600/10 text-emerald-700 flex items-center justify-center text-xs font-semibold">
                {{ strtoupper(mb_substr($m->name,0,1)) }}
              </div>
              <span class="font-medium text-sm text-gray-900 truncate">{{ $m->name }}</span>

              @if((int)$group->owner_id === (int)$m->id)
                <span class="px-2 py-0.5 text-[11px] rounded bg-yellow-100 text-yellow-800">Owner</span>
              @elseif((bool)($m->pivot->is_moderator ?? false))
                <span class="px-2 py-0.5 text-[11px] rounded bg-blue-100 text-blue-800">Moderator</span>
              @endif
            </div>

            @can('manageModerators', $group)
              @if((int)$group->owner_id !== (int)$m->id)
                <div class="flex items-center gap-2">
                  @if(!($m->pivot->is_moderator ?? false))
                    <form method="POST" action="{{ route('groups.moderators.promote', [$group, $m]) }}">
                      @csrf
                      <button class="px-3 py-1 text-xs rounded bg-emerald-600 text-white hover:bg-emerald-700">Promote</button>
                    </form>
                  @else
                    <form method="POST" action="{{ route('groups.moderators.demote', [$group, $m]) }}">
                      @csrf
                      <button class="px-3 py-1 text-xs rounded bg-gray-700 text-white hover:bg-gray-800">Demote</button>
                    </form>
                  @endif
                </div>
              @endif
            @endcan
          </div>
        @endforeach
      </div>

      @if (session('status'))
        <div class="mt-4 p-2 bg-emerald-50 text-emerald-800 rounded-md border border-emerald-100">
          {{ session('status') }}
        </div>
      @endif
    </div>
  </section>
</div>
@endsection
