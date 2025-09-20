<header role="banner">
  {{-- Skip to main content (accessibility) --}}
  <a href="#main"
     class="sr-only focus:not-sr-only focus-visible:fixed focus-visible:top-2 focus-visible:left-2
            focus-visible:z-[100] focus-visible:rounded-lg focus-visible:bg-emerald-600
            focus-visible:text-white focus-visible:px-3 focus-visible:py-2">
    Skip to main content
  </a>

  <nav aria-label="Primary"
       class="sticky top-0 z-50 bg-gradient-to-b from-white/95 to-emerald-50/20 backdrop-blur border-b border-emerald-100/60 shadow-sm relative">
    {{-- Brand hairline accent --}}
    <div class="absolute inset-x-0 top-0 h-0.5 bg-emerald-700"></div>

    {{-- Full-width row so the avatar can sit at the far right of the screen --}}
    <div class="w-full px-4 md:px-6 h-14 flex items-center gap-3">
      {{-- Left cluster (logo + optional centered search) stays in a centered max-width block --}}
      <div class="flex items-center gap-3 flex-1">
        <div class="max-w-6xl w-full mx-auto flex items-center gap-3">
          {{-- Logo + name --}}
          <a href="{{ Route::has('home') ? route('home') : url('/') }}"
             class="shrink-0 inline-flex items-center gap-2 group
                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 rounded-lg">
            <span class="inline-flex h-8 w-8 rounded-lg overflow-hidden ring-1 ring-emerald-200">
              <img src="{{ asset('favicon.svg') }}" alt="{{ config('app.name') }} logo"
                   class="h-full w-full object-contain" width="32" height="32">
            </span>
            <span class="font-bold tracking-tight bg-gradient-to-r from-emerald-800 to-emerald-600 bg-clip-text text-transparent
                          group-hover:from-emerald-700 group-hover:to-emerald-500 transition">
              {{ config('app.name', 'StudyHub') }}
            </span>
          </a>

          {{-- Slogan (slightly bolder, still subtle; hidden on xs) --}}
          <span class="ml-2 hidden sm:inline-block text-[11px] font-medium leading-none text-emerald-900/70">
            Collaboration made simple.
          </span>

          {{-- Search (visible ≥ sm) --}}
          @if (Route::has('search.index'))
            <form action="{{ route('search.index') }}" method="GET"
                  class="hidden sm:block flex-1 max-w-xl mx-auto">
          @else
            <form action="{{ url('/search') }}" method="GET"
                  class="hidden sm:block flex-1 max-w-xl mx-auto">
          @endif
              <label class="relative block">
                <span class="sr-only">Search</span>
                <input
                  name="q" value="{{ request('q') }}"
                  class="w-full rounded-xl border border-emerald-200/70 bg-white/90 py-2.5 ps-10 pe-9 text-sm
                         placeholder:text-emerald-900/40 shadow-sm
                         focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600
                         focus-visible:ring-offset-1 focus-visible:ring-offset-emerald-50 focus-visible:border-emerald-600 transition"
                  placeholder="Search groups, tasks, sessions…" type="search" autocomplete="off">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-emerald-700/80"
                     viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path fill-rule="evenodd"
                        d="M9 3.5a5.5 5.5 0 1 0 3.478 9.79l3.116 3.116a.75.75 0 1 0 1.06-1.06l-3.116-3.116A5.5 5.5 0 0 0 9 3.5Zm-4 5.5a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z"
                        clip-rule="evenodd"/>
                </svg>
                @if (request('q'))
                  <button
                    type="button"
                    onclick="this.closest('form').querySelector('input[name=q]').value='';this.closest('form').submit();"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-md text-emerald-800/70 hover:text-emerald-900 hover:bg-emerald-50
                           focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50"
                  >
                    <span class="sr-only">Clear</span>×
                  </button>
                @endif
              </label>
            </form>

          {{-- Spacer only on mobile so avatar still goes far right when search is hidden --}}
          <div class="flex-1 sm:hidden"></div>
        </div>
      </div>

      {{-- Right: actions + avatar/auth, pinned to screen’s far right --}}
      <div class="ms-auto flex items-center gap-2">
        @auth
          @if (Route::has('groups.create'))
            <a href="{{ route('groups.create') }}"
               class="hidden sm:inline-flex items-center rounded-xl bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800
                      focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 shadow-sm">
              + Create group
            </a>
          @endif

          <x-dropdown align="right" width="48">
            <x-slot name="trigger">
              <button
                class="h-10 rounded-xl pl-1.5 pr-2.5 flex items-center gap-2
                       hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50">
                {{-- Avatar: fixed square, clipped, with graceful fallback --}}
                <span class="inline-flex h-8 w-8 shrink-0 rounded-full overflow-hidden ring-1 ring-emerald-200 bg-emerald-50">
                  @php
                    $name = Auth::user()->name ?? 'User';
                    $initials = collect(explode(' ', trim($name)))->map(fn($p) => \Illuminate\Support\Str::substr($p,0,1))->take(2)->implode('');
                    $avatarUrl = Auth::user()->profile_photo_url
                      ?? 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=059669&color=fff&size=64';
                  @endphp
                  <img
                    src="{{ $avatarUrl }}"
                    alt="{{ $name }}"
                    class="h-full w-full object-cover"
                    onerror="this.remove(); this.parentElement.classList.add('flex','items-center','justify-center','text-white','bg-emerald-700','text-xs','font-semibold'); this.parentElement.textContent='{{ $initials }}';"
                  >
                </span>

                {{-- Name (truncate; hide on small screens if you want it tighter) --}}
                <span class="hidden md:block text-sm font-semibold text-emerald-950/90 truncate max-w-[12ch]">
                  {{ $name }}
                </span>

                <svg class="h-4 w-4 text-emerald-800/80" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.293l3.71-4.06a.75.75 0 1 1 1.1 1.02l-4.25 4.657a.75.75 0 0 1-1.1 0L5.21 8.29a.75.75 0 0 1 .02-1.08Z" clip-rule="evenodd"/>
                </svg>
              </button>
            </x-slot>

            <x-slot name="content">
              @if (Route::has('profile.edit'))
                <x-dropdown-link href="{{ route('profile.edit') }}"
                  class="font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 rounded-md">
                  Profile
                </x-dropdown-link>
              @endif

              @if (Route::has('groups.mine'))
                <x-dropdown-link href="{{ route('groups.mine') }}"
                  class="font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 rounded-md">
                  My Groups
                </x-dropdown-link>
              @endif

              @if (Route::has('preferences.edit'))
                <x-dropdown-link href="{{ route('preferences.edit') }}">Preferences</x-dropdown-link>
              @endif

              @if (Route::has('home'))
                <x-dropdown-link href="{{ route('home') }}"
                  class="font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 rounded-md">
                  Home
                </x-dropdown-link>
              @endif

              <div class="border-t border-gray-100 my-1"></div>

              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-dropdown-link :href="route('logout')"
                  onclick="event.preventDefault(); this.closest('form').submit();"
                  class="font-semibold text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 rounded-md">
                  Log Out
                </x-dropdown-link>
              </form>
            </x-slot>
          </x-dropdown>
        @else
          @if (Route::has('login'))
            <a href="{{ route('login') }}"
               class="rounded-xl px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50
                      focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50">
              Log in
            </a>
          @endif
          @if (Route::has('register'))
            <a href="{{ route('register') }}"
               class="rounded-xl px-3 py-2 text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800
                      focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-50 shadow-sm">
              Sign up
            </a>
          @endif
        @endauth
      </div>
    </div>
  </nav>
</header>