@props([
  'variant' => 'primary', // primary|outline|ghost
])

@php
$base = 'inline-flex items-center justify-center rounded-2xl px-4 py-2 text-sm transition';
$map = [
  'primary' => 'bg-violet-700 text-white hover:bg-violet-800',
  'outline' => 'border border-gray-300 hover:bg-gray-50',
  'ghost'   => 'hover:bg-gray-50',
];
@endphp

<button {{ $attributes->merge(['class' => $base.' '.($map[$variant] ?? $map['primary'])]) }}>
  {{ $slot }}
</button>
