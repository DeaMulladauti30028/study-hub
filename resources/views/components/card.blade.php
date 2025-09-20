@props(['title' => null, 'actions' => null])
<div {{ $attributes->merge(['class' => 'bg-white shadow-sm rounded-2xl']) }}>
  @if($title || $actions)
    <div class="px-4 py-3 border-b flex items-center justify-between">
      @if($title)<h3 class="text-sm font-semibold">{{ $title }}</h3>@endif
      {{ $actions }}
    </div>
  @endif
  <div class="p-4">
    {{ $slot }}
  </div>
</div>
