<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200">
            Search — {{ $group->name }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Search bar --}}
            <form method="GET" action="{{ route('groups.search.index', $group) }}" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Search contributions and materials…"
                       class="border rounded px-3 py-2 w-full sm:w-2/3" />
                <button class="px-3 py-2 border rounded">Search</button>
                @if($q)
                    <a class="text-xs underline" href="{{ route('groups.search.index', $group) }}">Clear</a>
                @endif
            </form>

            @if($q === '')
                <div class="p-4 border rounded text-sm text-gray-600 dark:text-gray-300">
                    Type a query to search across Contributions and Materials.
                </div>
            @else
                {{-- Contributions bucket --}}
                <div>
                    <h3 class="font-semibold mb-2">Contributions</h3>
                    @if($contribs->isEmpty())
                        <div class="p-3 border rounded text-sm text-gray-600">No results.</div>
                    @else
                        <div class="grid gap-3">
                            @foreach($contribs as $c)
                                <a href="{{ route('groups.contributions.show', [$group, $c]) }}" class="block p-3 border rounded hover:bg-gray-50">
                                    <div class="text-xs text-gray-500">
                                        {{ $c->user->name ?? 'User' }} • {{ $c->created_at?->diffForHumans() }}
                                        • Helpful: {{ $c->helpfuls_count }} • Comments: {{ $c->comments_count }}
                                    </div>
                                    <div class="font-medium flex items-center gap-2">
                                        {{ $c->title ?? 'Untitled' }}
                                        @if ($c->accepted_at)
                                            <span class="px-2 py-0.5 text-xs rounded bg-green-100 text-green-800">Endorsed</span>
                                        @endif
                                    </div>
                                    @if ($c->content)
                                        <div class="text-sm text-gray-600 mt-1 line-clamp-2">
                                            {{ \Illuminate\Support\Str::limit($c->content, 140) }}
                                        </div>
                                    @endif
                                    @if($c->tags->isNotEmpty())
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach($c->tags as $tag)
                                            <a href="{{ route('groups.contributions.index', [$group, 'tag' => $tag->slug]) }}"
                                            class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200">
                                            #{{ $tag->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Materials bucket --}}
                <div>
                    <h3 class="font-semibold mb-2">Materials</h3>
                    @if($materials->isEmpty())
                        <div class="p-3 border rounded text-sm text-gray-600">No results.</div>
                    @else
                        <div class="grid gap-3">
                            @foreach($materials as $m)
                                <div class="p-3 border rounded">
                                    <div class="font-medium">{{ $m->title ?? 'Untitled material' }}</div>
                                    @if($m->tags->isNotEmpty())
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach($m->tags as $tag)
                                                    <a href="{{ route('groups.materials.index', [$group, 'tag' => $tag->slug]) }}"
                                                    class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200">
                                                    #{{ $tag->name }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif

                                    <div class="text-xs text-gray-500">
                                        {{ $m->created_at?->diffForHumans() }}
                                        @if($m->mime_type) • {{ $m->mime_type }} @endif
                                        @if(method_exists($m, 'is_pinned') && $m->is_pinned) 
                                            <span class="ml-2 px-2 py-0.5 text-xs rounded bg-yellow-100 text-yellow-800">Pinned</span>
                                        @endif
                                    </div>
                                    <a class="text-xs underline mt-1 inline-block" href="{{ route('groups.materials.index', $group) }}">
                                        Open materials
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
