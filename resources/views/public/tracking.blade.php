@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="referrer" content="no-referrer">
        <meta name="description" content="Public repair status for {{ $shop->name }}.">

        <title>Repair status — {{ $shop->name }}</title>

        @if ($hasVite)
            @vite(['resources/css/public.css'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
        <div class="h-2 w-full" style="background-color: {{ $brandColor }}"></div>

        <main class="mx-auto w-full max-w-2xl px-5 py-10 sm:px-8">
            <header class="flex flex-wrap items-center gap-4">
                @if ($logoUrl)
                    <img
                        src="{{ $logoUrl }}"
                        alt="Shop logo"
                        width="256"
                        height="256"
                        class="h-auto max-h-16 w-auto max-w-40 object-contain"
                    >
                @endif

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Repair status</p>
                    <p class="mt-1 text-lg font-semibold">{{ $shop->name }}</p>
                </div>
            </header>

            <section aria-live="polite" class="mt-8 rounded-lg border border-stone-200 bg-white p-5 shadow-sm sm:p-6">
                <p class="text-sm font-medium text-stone-500">Current status</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $current['label'] }}</h1>
                <p class="mt-3 text-sm text-stone-600">
                    Updated
                    <time datetime="{{ $current['utc'] }}">{{ $current['local'] }}</time>
                </p>
            </section>

            <section class="mt-8">
                <h2 class="text-sm font-semibold uppercase tracking-[0.14em] text-stone-500">Timeline</h2>

                <ol class="mt-4 space-y-4">
                    @foreach ($events as $event)
                        <li class="border-l-2 border-stone-200 pl-4">
                            <p class="font-medium">{{ $event['label'] }}</p>
                            <p class="mt-1 text-sm text-stone-600">
                                <time datetime="{{ $event['utc'] }}">{{ $event['local'] }}</time>
                            </p>
                        </li>
                    @endforeach
                </ol>
            </section>

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a
                    href="{{ request()->fullUrl() }}"
                    rel="nofollow"
                    autofocus
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-5 text-sm font-semibold text-stone-800 transition hover:bg-stone-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-stone-600 focus-visible:ring-offset-2"
                >
                    Refresh status
                </a>

                <span class="text-sm text-stone-500">Times shown in {{ config('app.shop_timezone', 'Africa/Accra') }}.</span>
            </div>

            <p class="mt-8 border-t border-stone-200 pt-5 text-sm text-stone-500">
                This page shows public repair progress only. Contact the shop for questions about the repair.
            </p>
        </main>
    </body>
</html>
