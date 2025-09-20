<x-app-layout>
    <x-slot name="header">
      <h2 class="font-semibold text-xl text-emerald-900 leading-tight">Preferences</h2>
    </x-slot>
  
    <div class="py-6">
      <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))
          <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2">
            {{ session('status') }}
          </div>
        @endif
  
        <form method="POST" action="{{ route('preferences.update') }}" class="bg-white shadow-sm sm:rounded-xl border border-emerald-100">
          @csrf
          <div class="p-6">
            <p class="text-sm text-emerald-900/80 mb-4">
              Pick the topics you’re interested in. We’ll use these to personalize recommendations.
            </p>
  
            {{-- Quick filter (client-side) --}}
            <div x-data="{ q: '' }" class="mb-6">
              <label class="block text-sm font-medium text-emerald-900 mb-2">Filter topics</label>
              <input x-model="q" type="search" placeholder="Type to filter…"
                     class="w-full rounded-lg border border-emerald-200 bg-white/90 py-2 px-3 text-sm
                            placeholder:text-emerald-900/40 shadow-sm focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600">
            </div>
  
            <div x-data="{ q: '' }" x-init="$watch('$root.__x.$data.q', v => q = v)" class="space-y-8">
              @foreach($parents as $parent)
                <section class="border rounded-xl border-emerald-100">
                  <header class="px-4 py-3 bg-emerald-50/60 border-b border-emerald-100 rounded-t-xl">
                    <h3 class="font-semibold text-emerald-900">{{ $parent->name }}</h3>
                  </header>
                  <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    {{-- Parent checkbox --}}
                    @php $pid = 'cat-parent-'.$parent->id; @endphp
                    <label
                      x-show="!q || '{{ Str::lower($parent->name) }}'.includes(q.toLowerCase())"
                      for="{{ $pid }}"
                      class="flex items-center gap-2 rounded-lg border border-emerald-100 px-3 py-2 hover:bg-emerald-50/50">
                      <input type="checkbox" id="{{ $pid }}" name="categories[]"
                             value="{{ $parent->id }}"
                             @checked(in_array($parent->id, $selected))
                             class="rounded text-emerald-700 focus:ring-emerald-600">
                      <span class="text-emerald-900">{{ $parent->name }}</span>
                      <span class="ml-auto text-xs text-emerald-900/50 uppercase">Category</span>
                    </label>
  
                    {{-- Children checkboxes --}}
                    @foreach($parent->children as $child)
                      @php $cid = 'cat-'.$child->id; @endphp
                      <label
                        x-show="!q || '{{ Str::lower($child->name) }}'.includes(q.toLowerCase()) || '{{ Str::lower($parent->name) }}'.includes(q.toLowerCase())"
                        for="{{ $cid }}"
                        class="flex items-center gap-2 rounded-lg border border-emerald-100 px-3 py-2 hover:bg-emerald-50/50">
                        <input type="checkbox" id="{{ $cid }}" name="categories[]"
                               value="{{ $child->id }}"
                               @checked(in_array($child->id, $selected))
                               class="rounded text-emerald-700 focus:ring-emerald-600">
                        <span class="text-emerald-900">{{ $child->name }}</span>
                        <span class="ml-auto text-xs text-emerald-900/50">Subtopic</span>
                      </label>
                    @endforeach
                  </div>
                </section>
              @endforeach
            </div>
          </div>
  
          <div class="px-6 py-4 bg-emerald-50/60 border-t border-emerald-100 rounded-b-xl flex items-center justify-between">
            <a href="{{ route('home') }}" class="text-sm text-emerald-800 hover:underline">Back to Home</a>
            <button type="submit"
                    class="inline-flex items-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600">
              Save preferences
            </button>
          </div>
        </form>
      </div>
    </div>
  </x-app-layout>
  