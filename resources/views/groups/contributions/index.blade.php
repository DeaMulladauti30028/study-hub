<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl">{{ $group->name }} — Contributions</h2>
    </x-slot>

    <div class="max-w-5xl mx-auto p-4 space-y-4">
        @if (session('status'))
            <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif

        {{-- Filters/Search toolbar --}}
        <form method="GET" action="{{ route('groups.contributions.index', $group) }}" class="flex flex-wrap items-center gap-3 mb-3">
            {{-- Filter --}}
            <div>
                <label class="text-sm mr-1">Filter</label>
                <select name="filter" class="border rounded p-1" onchange="this.form.submit()">
                    <option value="" @selected(request('filter')===null || request('filter')==='')>All</option>
                    <option value="accepted" @selected(request('filter')==='accepted')>Accepted</option>
                    <option value="mine" @selected(request('filter')==='mine')>My posts</option>
                </select>
            </div>

            {{-- Sort (supports newest/oldest/helpful; add more if your controller supports it) --}}
            <div>
                <label class="text-sm mr-1">Sort</label>
                <select name="sort" class="border rounded p-1" onchange="this.form.submit()">
                    <option value="newest"  @selected(request('sort')==='newest' || request('sort')===null)>Newest</option>
                    <option value="helpful" @selected(request('sort')==='helpful')>Most helpful</option>
                    <option value="oldest"  @selected(request('sort')==='oldest')>Oldest</option>
                </select>
            </div>

            {{-- Search --}}
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Search contributions…"
                    class="border rounded px-3 py-2 w-64"
                />
                <button class="px-3 py-2 border rounded">Search</button>
            </div>

            {{-- Active tag pill --}}
            @if(request('tag'))
                <div class="text-sm">
                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800">
                        Tag: #{{ request('tag') }}
                    </span>
                    <a href="{{ route('groups.contributions.index', $group) }}" class="ml-2 underline text-xs">Clear</a>
                </div>
            @endif

            {{-- Reset link --}}
            @if (request()->has('filter') || request()->has('sort') || request()->filled('q') || request()->filled('tag'))
                <a href="{{ route('groups.contributions.index', $group) }}" class="text-sm underline">Reset</a>
            @endif
        </form>

        {{-- Create button --}}
        <div class="flex justify-end">
            <a class="px-3 py-2 rounded bg-blue-600 text-white" href="{{ route('groups.contributions.create', $group) }}">
                New contribution
            </a>
        </div>

        {{-- List --}}
        <div class="space-y-3">
            @forelse ($items as $c)
                <div class="p-3 rounded border">
                    {{-- Header --}}
                    <a href="{{ route('groups.contributions.show', [$group, $c]) }}" class="block hover:bg-gray-50 rounded p-2 -m-2">
                        <div class="text-sm text-gray-500">
                            {{ $c->user->name ?? 'User' }} • {{ $c->created_at?->diffForHumans() }}
                        </div>

                        <div class="font-medium flex items-center gap-2">
                            {{ $c->title ?? 'Untitled' }}

                            {{-- Endorsed badge (driven by accepted_at) --}}
                            @if ($c->accepted_at)
                                <span class="ml-2 px-2 py-0.5 text-xs rounded bg-green-100 text-green-800">Endorsed</span>
                            @endif
                        </div>
                    </a>

                    {{-- Tags --}}
                    @if($c->tags->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach($c->tags as $tag)
                                @php
                                    // Preserve current filters/search when clicking a tag; drop page param
                                    $params = array_merge(request()->except('page', 'tag'), ['tag' => $tag->slug]);
                                @endphp
                                <a href="{{ route('groups.contributions.index', [$group] + $params) }}"
                                   class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200">
                                    #{{ $tag->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    {{-- Meta + actions --}}
                    <div class="mt-2 flex flex-wrap items-center justify-between">
                        <div class="text-xs text-gray-500">
                            Helpful: {{ $c->helpfuls_count }} • Comments: {{ $c->comments_count }}
                        </div>

                        <div class="flex items-center gap-2">
                            {{-- Endorse / Unendorse (owner or moderator) --}}
                            @can('endorse', $c)
                                @if (!$c->accepted_at)
                                    <form method="POST" action="{{ route('contributions.endorse', [$group, $c]) }}" class="inline">
                                        @csrf
                                        <button class="px-3 py-1 text-xs rounded bg-emerald-600 text-white">Endorse</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('contributions.unendorse', [$group, $c]) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button class="px-3 py-1 text-xs rounded bg-gray-700 text-white">Remove endorsement</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-gray-500">No contributions yet.</p>
            @endforelse
        </div>

        {{-- Pagination --}}
        {{ $items->links() }}
    </div>
</x-app-layout>
