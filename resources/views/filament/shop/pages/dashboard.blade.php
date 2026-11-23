<x-filament-panels::page>
    @php($tenant = \Filament\Facades\Filament::getTenant())
    @php($metrics = $this->summaryMetrics())

    <section class="management-hero" aria-label="Shop workspace overview">
        <div>
            <p>SHOP WORKSPACE · {{ strtoupper($tenant->name) }}</p>
            <h2>Your shop.<br><em>In good hands.</em></h2>
            <span>Bring people, places, and progress together.</span>
            <a href="{{ url('/counter') }}">Open repair counter <b aria-hidden="true">↗</b></a>
        </div>
        <div class="management-emblem" aria-hidden="true">
            <x-brand />
            <span>YOUR PEOPLE.<br>YOUR STANDARD.<br>ONE WORKSPACE.</span>
        </div>
    </section>

    <div class="management-links">
        <a href="{{ route('filament.shop.resources.shop-memberships.index', ['tenant' => $tenant->slug]) }}">
            <span>01 <b aria-hidden="true">↗</b></span>
            <h3>People &amp; access</h3>
            <p>Manage staff accounts and branch permissions.</p>
            <p class="rs-card-stat">{{ $metrics['enabled_staff'] }} active {{ \Illuminate\Support\Str::plural('member', $metrics['enabled_staff']) }}</p>
        </a>

        <a href="{{ route('filament.shop.pages.invite-staff', ['tenant' => $tenant->slug]) }}">
            <span>02 <b aria-hidden="true">↗</b></span>
            <h3>Invite staff</h3>
            <p>Issue one-time front-desk or technician invitations.</p>
            <p class="rs-card-stat">{{ $metrics['pending_invitations'] }} pending {{ \Illuminate\Support\Str::plural('invite', $metrics['pending_invitations']) }}</p>
        </a>

        <a href="{{ route('filament.shop.resources.branches.index', ['tenant' => $tenant->slug]) }}">
            <span>03 <b aria-hidden="true">↗</b></span>
            <h3>Your branches</h3>
            <p>Keep each location organized and accessible.</p>
            <p class="rs-card-stat">{{ $metrics['active_branches'] }} active {{ \Illuminate\Support\Str::plural('branch', $metrics['active_branches']) }}</p>
        </a>

        <a href="{{ route('filament.shop.pages.settings', ['tenant' => $tenant->slug]) }}">
            <span>04 <b aria-hidden="true">↗</b></span>
            <h3>Shop identity</h3>
            <p>Set your shop name, brand color, and public logo.</p>
            <p class="rs-card-stat">Public branding</p>
        </a>

        <a href="{{ route('filament.shop.pages.workflow', ['tenant' => $tenant->slug]) }}">
            <span>05 <b aria-hidden="true">↗</b></span>
            <h3>Workflow labels</h3>
            <p>Customize staff and customer status labels and collection SMS.</p>
            <p class="rs-card-stat">Status &amp; SMS rules</p>
        </a>

        <a href="{{ route('filament.shop.pages.tracking-links', ['tenant' => $tenant->slug]) }}">
            <span>06 <b aria-hidden="true">↗</b></span>
            <h3>Tracking &amp; messages</h3>
            <p>Rotate or revoke customer links and review SMS delivery.</p>
            <p class="rs-card-stat {{ $metrics['ambiguous_sms'] > 0 ? 'is-alert' : '' }}">
                @if ($metrics['ambiguous_sms'] > 0)
                    {{ $metrics['ambiguous_sms'] }} ambiguous SMS to review
                @else
                    {{ $metrics['active_links'] }} active {{ \Illuminate\Support\Str::plural('link', $metrics['active_links']) }}
                @endif
            </p>
        </a>
    </div>

    {{ $this->content }}
</x-filament-panels::page>
