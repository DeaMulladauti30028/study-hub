@props(['tone' => 'info']) {{-- info|success|warn|danger|muted --}}
@php
  $map = [
    'info'    => 'bg-violet-100 text-violet-700',
    'success' => 'bg-green-100 text-green-700',
    'warn'    => 'bg-amber-100 text-amber-700',
    'danger'  => 'bg-red-100 text-red-700',
    'muted'   => 'bg-gray-100 text-gray-700',
  ];
@endphp
<span {{ $attributes->merge(['class' => 'text-xs px-2 py-0.5 rounded-full '.$map[$tone]]) }}>
  {{ $slot }}
</span>
