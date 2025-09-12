<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl">Edit Contribution</h2>
    </x-slot>

    <div class="max-w-3xl mx-auto p-4 space-y-4">
        <form method="POST" action="{{ route('groups.contributions.update', [$group, $contribution]) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium">Title</label>
                <input name="title" value="{{ old('title', $contribution->title) }}" class="w-full border rounded p-2">
                @error('title') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium">Content (optional)</label>
                <textarea name="content" rows="5" class="w-full border rounded p-2">{{ old('content', $contribution->content) }}</textarea>
                @error('content') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
            </div>

            <div class="space-y-1">
                <label class="block text-sm font-medium">Replace file (optional)</label>
                @if ($contribution->file_path)
                    <div class="text-xs text-gray-500">
                        Current: {{ $contribution->mime_type }}
                        — <a class="underline" target="_blank" href="{{ route('groups.contributions.file', [$group, $contribution]) }}">view</a>
                    </div>
                @endif
                <input type="file" name="file" class="w-full">
                @error('file') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
            </div>

            {{-- Tags (optional, comma-separated) --}}
            @php
            $existingTagsCsv = isset($contribution)
                ? $contribution->tags->pluck('name')->implode(', ')
                : '';
            @endphp
            <div class="mt-3">
            <label for="tags_csv" class="block text-sm font-medium">Tags</label>
            <input id="tags_csv" name="tags_csv" type="text"
                value="{{ old('tags_csv', $existingTagsCsv) }}"
                placeholder="e.g. math, slides, exam prep"
                class="mt-1 w-full border rounded px-3 py-2">
            <p class="mt-1 text-xs text-gray-500">Comma-separated (max ~20 tags).</p>
            @error('tags') <div class="text-sm text-red-600">{{ $message }}</div> @enderror
            @error('tags_csv') <div class="text-sm text-red-600">{{ $message }}</div> @enderror
            </div>


            <p class="text-sm text-gray-500">Provide text or upload a file (at least one is required).</p>

            <div class="flex gap-2">
                <a href="{{ route('groups.contributions.show', [$group, $contribution]) }}" class="px-3 py-2 rounded border">Cancel</a>
                <button class="px-3 py-2 rounded bg-blue-600 text-white">Save changes</button>
            </div>
        </form>
    </div>
</x-app-layout>
