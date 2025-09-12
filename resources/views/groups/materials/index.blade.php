<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $group->name }} — Materials
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            {{-- Upload (members only) --}}
            @can('create', [\App\Models\GroupMaterial::class, $group])
                <div class="border rounded p-4">
                    <div class="font-medium mb-2">Share a resource</div>
                    <form method="POST" action="{{ route('groups.materials.store', $group) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <input type="file" name="file" required class="block">
                        @error('file') <div class="text-sm text-red-600">{{ $message }}</div> @enderror

                        <input type="text" name="title" class="border rounded px-3 py-2 w-full" placeholder="Title (optional)">

                        <div>
                            <label for="tags_csv" class="block text-sm font-medium">Tags</label>
                            <input id="tags_csv" name="tags_csv" type="text" value="{{ old('tags_csv') }}"
                                   placeholder="e.g. slides, worksheet, chapter 2"
                                   class="mt-1 w-full border rounded px-3 py-2">
                            <p class="mt-1 text-xs text-gray-500">Comma-separated (max ~20 tags).</p>
                            @error('tags') <div class="text-sm text-red-600">{{ $message }}</div> @enderror
                            @error('tags_csv') <div class="text-sm text-red-600">{{ $message }}</div> @enderror
                        </div>

                        <button class="px-3 py-2 rounded bg-black text-white">Upload</button>
                    </form>
                </div>
            @endcan

            {{-- Toolbar: search + basic type + sort --}}
            <form method="GET" action="{{ route('groups.materials.index', $group) }}" class="flex flex-wrap items-center gap-3">
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Search title, type, or tag…"
                       class="w-64 rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700" />

                <select name="type" class="rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700">
                    <option value="">All types</option>
                    <option value="image"  @selected(request('type')==='image')>Images</option>
                    <option value="pdf"    @selected(request('type')==='pdf')>PDF</option>
                    <option value="video"  @selected(request('type')==='video')>Videos</option>
                    <option value="slides" @selected(request('type')==='slides')>Slides</option>
                    <option value="sheets" @selected(request('type')==='sheets')>Sheets</option>
                    <option value="docs"   @selected(request('type')==='docs')>Docs</option>
                </select>

                <select name="sort" class="rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700">
                    <option value="new"   @selected(request('sort','new')==='new')>Newest</option>
                    <option value="old"   @selected(request('sort')==='old')>Oldest</option>
                    <option value="title" @selected(request('sort')==='title')>A → Z (Title)</option>
                    <option value="type"  @selected(request('sort')==='type')>File Type</option>
                    {{-- enable if controller supports it:
                    <option value="size"  @selected(request('sort')==='size')>File Size</option> --}}
                </select>

                <button class="px-3 py-2 rounded bg-black text-white">Apply</button>

                @if(request()->filled('q') || request()->filled('type') || request()->filled('sort') || request()->filled('tag'))
                    <a href="{{ route('groups.materials.index', $group) }}"
                       class="px-3 py-2 rounded border border-gray-300 dark:border-gray-700">Reset</a>
                @endif
            </form>

            {{-- Active tag pill --}}
            @if(request('tag'))
                <div class="text-sm">
                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800">
                        Tag: #{{ request('tag') }}
                    </span>
                    <a href="{{ route('groups.materials.index', $group) }}" class="ml-2 underline text-xs">Clear</a>
                </div>
            @endif

            {{-- Alpine helper (hide until ready) --}}
            <style>[x-cloak]{ display:none !important; }</style>

            @php
                // Partition current page into pinned vs others (pagination still uses $materials)
                [$pinned, $others] = $materials->getCollection()->partition(fn($m) => !is_null($m->pinned_at));
            @endphp

            {{-- Pinned --}}
            @if($pinned->isNotEmpty())
                <h3 class="mt-2 mb-2 text-sm font-semibold text-yellow-800">Pinned</h3>
                <div class="divide-y rounded border mb-6" x-data="{ open:false, src:'' }">
                    @foreach ($pinned as $m)
                        @include('groups.materials.partials._material_row', ['m' => $m, 'group' => $group])
                    @endforeach

                    {{-- Lightbox Modal --}}
                    <div x-cloak x-show="open" x-transition
                         @keydown.window.escape="open=false"
                         class="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div class="absolute inset-0 bg-black/70" @click="open=false"></div>
                        <div class="relative z-10 max-w-6xl max-h-[90vh] w-auto">
                            <button @click="open=false"
                                    class="absolute -top-3 -right-3 bg-white text-black rounded-full w-8 h-8 grid place-items-center shadow">✕</button>
                            <img :src="src" alt="Preview" class="max-h-[90vh] max-w-[90vw] rounded shadow-lg">
                        </div>
                    </div>
                </div>
            @endif

            {{-- Others --}}
            <h3 class="mt-2 mb-2 text-sm font-semibold text-gray-800">All materials</h3>
            <div class="divide-y rounded border" x-data="{ open:false, src:'' }">
                @forelse ($others as $m)
                    @include('groups.materials.partials._material_row', ['m' => $m, 'group' => $group])
                @empty
                    <div class="p-6 text-center text-gray-600 dark:text-gray-300">No materials yet.</div>
                @endforelse

                {{-- Lightbox Modal --}}
                <div x-cloak x-show="open" x-transition
                     @keydown.window.escape="open=false"
                     class="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div class="absolute inset-0 bg-black/70" @click="open=false"></div>
                    <div class="relative z-10 max-w-6xl max-h-[90vh] w-auto">
                        <button @click="open=false"
                                class="absolute -top-3 -right-3 bg-white text-black rounded-full w-8 h-8 grid place-items-center shadow">✕</button>
                        <img :src="src" alt="Preview" class="max-h-[90vh] max-w-[90vw] rounded shadow-lg">
                    </div>
                </div>
            </div>

            {{-- Pagination (for the full paginator, not the partitioned chunks) --}}
            <div>
                {{ $materials->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
