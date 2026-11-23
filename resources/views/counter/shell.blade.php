@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <x-pwa-head />
        <meta name="robots" content="noindex, nofollow">

        <title>Repair Smart Counter</title>

        @if ($hasVite)
            @vite(['resources/counter/counter.css', 'resources/counter/main.ts'])
        @endif
    </head>
    <body class="counter-page bg-stone-100 text-stone-900 antialiased">
        <div data-counter-offline hidden class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-4 py-1.5 text-xs sm:px-8">
                <p data-offline-status role="status" aria-live="polite" class="text-stone-600">Preparing offline…</p>
                <button
                    type="button"
                    data-offline-retry
                    hidden
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-3 text-xs font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                >
                    Retry
                </button>
            </div>
        </div>

        <div data-counter-update hidden class="border-b border-amber-200 bg-amber-50">
            <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-4 py-2 text-xs sm:px-8">
                <p data-update-status role="status" aria-live="polite" class="text-amber-950">
                    A new counter version is available. It will install after you finish current work.
                </p>
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        data-update-accept
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-stone-900 px-3 text-xs font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-600"
                    >
                        Update
                    </button>
                    <button
                        type="button"
                        data-update-dismiss
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-amber-300 bg-white px-3 text-xs font-semibold text-amber-900 hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-600"
                    >
                        Later
                    </button>
                </div>
            </div>
        </div>

        <div class="counter-host">
            <div id="counter-root" data-state="loading">
                <noscript>
                    <div class="mx-auto w-full max-w-md px-5 py-10">
                        <h1 class="text-2xl font-semibold">Repair Smart Counter</h1>
                        <p class="mt-4 text-sm text-stone-600">
                            JavaScript is required for the counter. Enable it and reload the page.
                        </p>
                    </div>
                </noscript>
            </div>
        </div>

        <x-install-guide />
    </body>
</html>
