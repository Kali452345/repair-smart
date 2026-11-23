@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <x-pwa-head />
        <meta name="description" content="Repair tracking for electronics shops.">

        <title>{{ config('app.name', 'Repair Smart') }}</title>

        @if ($hasVite)
            @vite(['resources/css/public.css', 'resources/js/public.js'])
        @endif
    </head>
    <body class="home-page antialiased">
        <header class="home-header"><a href="{{ url('/') }}" aria-label="Repair Smart home"><x-brand /></a><div class="home-header-actions"><x-install-button /><a class="home-signin" href="{{ route('login') }}">Staff sign-in <span aria-hidden="true">↗</span></a></div></header>
        <main>
            <section class="home-hero">
                <div class="home-copy"><p class="public-eyebrow"><span></span> THE REPAIR WORKSPACE</p><h1>Good repairs.<br><em>Beautifully<br>in sync.</em></h1><p class="home-intro">Check in a device. Keep the work moving. Give every customer a clearer picture of what comes next.</p><a class="primary-action" href="{{ url('/counter') }}">Open repair counter <span aria-hidden="true">↗</span></a><p class="hero-footnote">For the people bringing devices back to life.</p></div>
                <div class="home-visual"><div class="visual-heading"><span>FROM CHECK-IN TO COLLECTION</span><span>↗</span></div><x-workshop-art /><div class="visual-footer"><span class="live-dot"></span>Less admin. More repair.</div></div>
            </section>
        </main>
        <footer class="home-footer"><span>Repair Smart. Built for the workbench.</span><p>Customer tracking links are provided by the repairing shop.</p></footer>
        <x-install-guide />
    </body>
</html>
