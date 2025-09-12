@php
    $previewUrl = route('groups.materials.preview', [$group, $m]);
    $mime = $m->mime_type ?? '';
    $previewableImage = str_starts_with($mime, 'image/');
    $previewablePdf   = $mime === 'application/pdf';
    $size = (float) ($m->file_size ?? 0);
    $humanSize = $size > 1048576 ? round($size/1048576,1).' MB' : round(max($size,1)/1024,1).' KB';
@endphp

<div class="p-4 space-y-3">
    {{-- Header: badge + title + meta --}}
    <div class="flex items-start justify-between gap-3">
        <div>
            <span class="px-2 py-0.5 text-xs rounded bg-gray-100 dark:bg-gray-800 mr-2">
                {{ $m->category ?? 'FILE' }}
            </span>
            <span class="font-medium">{{ $m->title ?? 'Untitled material' }}</span>

            @if($m->pinned_at)
                <span class="ml-2 px-2 py-0.5 text-xs rounded bg-yellow-100 text-yellow-800">Pinned</span>
            @endif

            <div class="text-sm text-gray-600 dark:text-gray-300">
                {{ $m->original_name ?? basename($m->file_path) }} · {{ $humanSize }}
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex gap-3 items-center shrink-0">
            @can('delete', $m)
                <form method="POST" action="{{ route('groups.materials.destroy', [$group, $m]) }}" onsubmit="return confirm('Delete this material?')">
                    @csrf @method('DELETE')
                    <button class="text-red-600 underline">Delete</button>
                </form>
            @endcan

            @can('pin', $m)
                @if(!$m->pinned_at)
                    <form method="POST" action="{{ route('groups.materials.pin', [$group, $m]) }}">
                        @csrf
                        <button class="text-amber-700 underline">Pin</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('groups.materials.unpin', [$group, $m]) }}">
                        @csrf @method('DELETE')
                        <button class="text-gray-700 underline">Unpin</button>
                    </form>
                @endif
            @endcan

            <x-report-button :group="$group" type="material" :id="$m->id" />

            <a class="underline" href="{{ route('groups.materials.download', [$group, $m]) }}">Download</a>
        </div>
    </div>

    {{-- Tags (below header/actions) --}}
    @if($m->tags->isNotEmpty())
        <div class="mt-1 flex flex-wrap gap-1">
            @foreach($m->tags as $tag)
                @php
                    // Preserve q/type/sort; drop page when switching tag
                    $params = array_merge(request()->except('page','tag'), ['tag' => $tag->slug]);
                @endphp
                <a href="{{ route('groups.materials.index', [$group] + $params) }}"
                   class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200">
                    #{{ $tag->name }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- Inline preview block --}}
    @if ($previewableImage)
        <a href="#" @click.prevent="src='{{ $previewUrl }}'; open=true" class="group block relative">
            <img src="{{ $previewUrl }}" alt="{{ $m->title }}" loading="lazy"
                 class="w-full h-72 object-cover rounded border transition-transform group-hover:scale-105">
            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/25 transition"></div>
        </a>
    @elseif ($previewablePdf)
        <iframe src="{{ $previewUrl }}#toolbar=0&navpanes=0&scrollbar=0"
                class="w-full h-72 rounded border" loading="lazy"></iframe>
    @else
        <div class="w-full h-72 rounded border flex flex-col items-center justify-center text-gray-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M7 21h10a2 2 0 002-2V7a2 2 0 00-.586-1.414l-5-5A2 2 0 0012 0H7a2 2 0 00-2 2v17a2 2 0 002 2z"/>
            </svg>
            <a href="{{ route('groups.materials.download', [$group, $m]) }}"
               class="px-3 py-1.5 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700">
                Download to view
            </a>
        </div>
    @endif
</div>
