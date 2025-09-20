@props(['title','desc'=>null,'action'=>null])
<div class="text-center py-10 border rounded-2xl">
  <div class="text-base font-medium">{{ $title }}</div>
  @if($desc)<p class="text-sm text-gray-600 mt-1">{{ $desc }}</p>@endif
  @if($action)<div class="mt-4">{{ $action }}</div>@endif
</div>
