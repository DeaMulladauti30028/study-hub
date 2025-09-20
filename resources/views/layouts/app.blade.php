<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>{{ config('app.name', 'Study Hub') }}</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-dvh bg-gray-50 text-gray-800 antialiased">
<div id="app" class="min-h-dvh flex flex-col">
@include('layouts.navigation')

<!-- Page Header (optional) -->
@isset($header)
<header class="bg-white border-b border-gray-200/80">
<div class="max-w-6xl mx-auto px-6 py-5">
{{ $header }}
</div>
</header>
@endisset

<!-- Page Content -->
<main class="flex-1">
<div class="max-w-6xl mx-auto px-6 py-8 md:py-10">
{{ $slot ?? '' }}
@yield('content')
</div>
</main>

<!-- Toast container (top-right) -->
<div id="toast-root" class="fixed top-4 right-4 z-50 space-y-2 pointer-events-none"></div>
</div>
</body>
</html>