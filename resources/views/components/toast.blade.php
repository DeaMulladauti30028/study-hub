@props(['message' => null, 'type' => 'ok']) {{-- ok|error --}}
@php
  $wrap = 'fixed top-4 right-4 z-50';
  $base = 'rounded-2xl shadow px-4 py-3 text-sm';
  $ok   = 'bg-white border border-gray-200';
  $err  = 'bg-red-50 border border-red-200 text-red-800';
@endphp

<div class="{{ $wrap }}">
  <div class="{{ $base.' '.($type === 'error' ? $err : $ok) }}"
       x-data="{ show: true }"
       x-init="setTimeout(()=> show=false, 2200)"
       x-show="show"
       x-transition>
    {{ $message ?? $slot }}
  </div>
</div>
