@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Repair tracking for electronics shops.">

        <title>{{ config('app.name', 'Repair Smart') }}</title>

        @if ($hasVite)
            @vite(['resources/css/public.css', 'resources/js/public.js'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
        <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-5 py-12 sm:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Repair Smart</p>

                <h1 class="mt-4 text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">
                    Repair tracking for electronics shops.
                </h1>

                <p class="mt-5 max-w-xl text-base leading-7 text-stone-600">
                    Check in a device, keep every repair organized, and give customers a clear
                    status link from intake to collection.
                </p>

                @if (Route::has('login'))
                    <a
                        href="{{ route('login') }}"
                        class="mt-8 inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-5 text-sm font-semibold text-white transition hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                    >
                        Staff sign-in
                    </a>
                @endif
            </div>

            <p class="mt-12 border-t border-stone-200 pt-5 text-sm text-stone-500">
                Customer tracking links are provided by the repairing shop.
            </p>
        </main>
    </body>
</html>
