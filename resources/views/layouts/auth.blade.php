@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>@yield('title', 'Staff') — {{ config('app.name', 'Repair Smart') }}</title>

        @if ($hasVite)
            @vite(['resources/css/public.css'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-5 py-10 sm:px-8">
            <a href="{{ url('/') }}" class="mb-5 text-sm font-semibold text-teal-700">
                Repair Smart
            </a>

            <div class="rounded-lg border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
                @yield('content')
            </div>
        </main>
    </body>
</html>
