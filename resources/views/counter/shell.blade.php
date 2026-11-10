@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#0F766E">

        <title>Repair Smart Counter</title>

        @if ($hasVite)
            @vite(['resources/counter/counter.css', 'resources/counter/main.ts'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-100 text-stone-900 antialiased">
        <main>
            <div id="counter-root" data-state="loading" class="min-h-screen">
                <noscript>
                    <div class="mx-auto w-full max-w-md px-5 py-10">
                        <h1 class="text-2xl font-semibold">Repair Smart Counter</h1>
                        <p class="mt-4 text-sm text-stone-600">
                            JavaScript is required for the counter. Enable it and reload the page.
                        </p>
                    </div>
                </noscript>
            </div>
        </main>
    </body>
</html>
