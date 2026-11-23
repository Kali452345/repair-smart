@php
    $hasVite = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <x-pwa-head />
        <meta name="robots" content="noindex, nofollow">

        <title>@yield('title', 'Staff') — {{ config('app.name', 'Repair Smart') }}</title>

        @if ($hasVite)
            @vite(['resources/css/public.css', 'resources/js/public.js'])
        @endif
    </head>
    <body class="auth-page antialiased">
        <div class="auth-layout">
            <aside class="auth-story">
                <a href="{{ url('/') }}" aria-label="Repair Smart home"><x-brand /></a>
                <div class="auth-story-copy"><p class="public-eyebrow">LESS CHASING. MORE CLARITY.</p><h2>Great repairs.<br><em>Clearer journeys.</em></h2><p>One considered workspace for the people bringing devices back to life.</p></div>
                <x-workshop-art />
                <div class="auth-story-footer"><span>Built for the workbench.</span><span>Ready for the everyday.</span></div>
            </aside>
            <main class="auth-main">
                <div class="auth-entry-header"><a href="{{ url('/') }}" class="auth-mobile-brand" aria-label="Repair Smart home"><x-brand /></a><x-install-button /></div>
                <div class="auth-form-wrap"><div class="form-eyebrow">YOUR WORKSPACE, ONE SIGN-IN AWAY</div><div class="auth-card">@yield('content')</div><p class="auth-footnote">Repair Smart <span>·</span> Keep good work moving.</p></div>
            </main>
        </div>
        <x-install-guide />
    </body>
</html>
