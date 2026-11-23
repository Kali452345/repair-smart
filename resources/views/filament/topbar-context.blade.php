@php
    $tenant = \Filament\Facades\Filament::getTenant();
@endphp

<div class="rs-topbar-context">
    @if ($tenant)
        <span class="rs-topbar-tenant" title="{{ $tenant->name }}">
            {{ $tenant->name }}
        </span>
    @endif

    <a href="{{ url('/counter') }}" class="rs-topbar-link">
        Counter
    </a>
</div>
