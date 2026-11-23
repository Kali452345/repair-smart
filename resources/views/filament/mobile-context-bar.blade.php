@php
    $tenant = \Filament\Facades\Filament::getTenant();
@endphp

<div class="rs-mobile-context-bar">
    <div class="rs-mobile-context-meta">
        <span class="rs-mobile-context-kicker">{{ $tenant ? 'Active shop' : 'Workspace' }}</span>
        <strong class="rs-mobile-context-name">{{ $tenant ? $tenant->name : 'Platform admin' }}</strong>
    </div>

    <a href="{{ url('/counter') }}" class="rs-mobile-context-link">
        Open counter <span aria-hidden="true">↗</span>
    </a>
</div>
