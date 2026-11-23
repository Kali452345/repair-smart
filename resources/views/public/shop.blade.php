@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="robots" content="noindex, nofollow">
        <meta name="description" content="Repair tracking for {{ $shop->name }}.">

        <title>{{ $shop->name }} — Repair tracking</title>

        @if ($hasVite)
            @vite(['resources/css/public.css'])
        @endif
    </head>
    <body class="shop-page min-h-screen bg-stone-50 text-stone-900 antialiased">
        <div class="h-2 w-full" style="background-color: {{ $brandColor }}"></div>

        <main class="mx-auto flex min-h-[calc(100dvh-0.5rem)] max-w-2xl flex-col justify-center px-5 py-12 sm:px-8">
            <div class="max-w-xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Repair tracking</p>

                @if ($logoUrl)
                    <img
                        src="{{ $logoUrl }}"
                        alt="Shop logo"
                        width="256"
                        height="256"
                        class="mt-5 h-auto max-h-24 w-auto max-w-[256px] object-contain"
                    >
                @endif

                <h1 class="mt-4 text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">
                    {{ $shop->name }}
                </h1>

                <p class="mt-5 text-base leading-7 text-stone-600">
                    Open the secure tracking link provided by the shop to see the latest public
                    repair status and timeline.
                </p>

                <div class="mt-6 rounded-lg border border-stone-200 bg-white px-4 py-4 text-sm leading-6 text-stone-600">
                    Your tracking link opens the latest status without a customer account. If the link
                    is missing or has expired, contact the shop for a new one.
                </div>

                <p class="mt-6 text-sm">
                    <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center font-medium text-stone-700 underline decoration-stone-300 underline-offset-4 hover:text-stone-900">
                        Repair Smart
                    </a>
                </p>
            </div>
        </main>
    </body>
</html>
