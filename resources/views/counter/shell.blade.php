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
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="RS Counter">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

        <link rel="manifest" href="{{ route('counter.manifest', absolute: false) }}">
        <link rel="apple-touch-icon" sizes="180x180" href="/pwa/icons/apple-touch-icon-180.png">

        <title>Repair Smart Counter</title>

        @if ($hasVite)
            @vite(['resources/counter/counter.css', 'resources/counter/main.ts'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-100 text-stone-900 antialiased">
        <div data-counter-offline hidden class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-5 py-2 text-xs sm:px-8">
                <p data-offline-status role="status" aria-live="polite" class="text-stone-600">Preparing offline…</p>
                <button
                    type="button"
                    data-offline-retry
                    hidden
                    class="inline-flex min-h-9 items-center justify-center rounded-md border border-stone-300 bg-white px-3 text-xs font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                >
                    Retry
                </button>
            </div>
        </div>

        <div data-counter-update hidden class="border-b border-amber-200 bg-amber-50">
            <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-5 py-2 text-xs sm:px-8">
                <p data-update-status role="status" aria-live="polite" class="text-amber-950">
                    A new counter version is available. It will install after you finish current work.
                </p>
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        data-update-accept
                        class="inline-flex min-h-9 items-center justify-center rounded-md bg-stone-900 px-3 text-xs font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-600"
                    >
                        Update
                    </button>
                    <button
                        type="button"
                        data-update-dismiss
                        class="inline-flex min-h-9 items-center justify-center rounded-md border border-amber-300 bg-white px-3 text-xs font-semibold text-amber-900 hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-600"
                    >
                        Later
                    </button>
                </div>
            </div>
        </div>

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

        <div data-counter-install hidden class="fixed inset-x-4 bottom-4 z-50 flex justify-end sm:inset-x-auto sm:right-4 sm:w-96">
            <div class="w-full rounded-xl border border-stone-200 bg-white p-3 shadow-lg">
                <button
                    type="button"
                    data-install-open
                    aria-expanded="false"
                    aria-controls="counter-install-help"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-stone-900 px-4 text-sm font-semibold text-white hover:bg-stone-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2"
                >
                    Install app
                </button>

                <div
                    id="counter-install-help"
                    data-install-help
                    role="region"
                    aria-label="How to install the counter"
                    hidden
                    class="mt-3 rounded-lg border border-stone-200 bg-stone-50 p-3 text-sm text-stone-700"
                >
                    <p class="font-semibold text-stone-900">Install the counter</p>
                    <p class="mt-2">Android Chrome: open the browser menu and choose <span class="font-medium">Add to Home screen</span>.</p>
                    <p class="mt-1">iPhone/iPad Safari: tap <span class="font-medium">Share</span>, then <span class="font-medium">Add to Home Screen</span>.</p>
                    <button
                        type="button"
                        data-install-close
                        class="mt-3 inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 text-sm font-semibold text-stone-800 hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </body>
</html>
