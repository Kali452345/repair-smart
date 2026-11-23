<x-filament-panels::page>
    @php($metrics = $this->summaryMetrics())

    <section class="management-hero" aria-label="Platform workspace overview">
        <div>
            <p>PLATFORM WORKSPACE</p>
            <h2>Good foundations.<br><em>Better repair journeys.</em></h2>
            <span>Support independent shops with one considered platform.</span>
            <a href="{{ route('filament.platform.resources.shops.index') }}">Manage shops <b aria-hidden="true">↗</b></a>
        </div>
        <div class="management-emblem" aria-hidden="true">
            <x-brand />
            <span>INDEPENDENT SHOPS.<br>A SHARED STANDARD.<br>ROOM TO GROW.</span>
        </div>
    </section>

    <div class="management-links">
        <a href="{{ route('filament.platform.resources.shops.index') }}">
            <span>01 <b aria-hidden="true">↗</b></span>
            <h3>Shops &amp; onboarding</h3>
            <p>Provision shops and manage platform access.</p>
            <p class="rs-card-stat">{{ $metrics['enabled_shops'] }} of {{ $metrics['total_shops'] }} enabled</p>
        </a>

        <a href="{{ route('filament.platform.pages.invite-owner') }}">
            <span>02 <b aria-hidden="true">↗</b></span>
            <h3>Invite owner</h3>
            <p>Issue a one-time onboarding link for a shop owner.</p>
            <p class="rs-card-stat">48-hour single-use link</p>
        </a>

        <a href="{{ route('filament.platform.resources.device-catalog.index') }}">
            <span>03 <b aria-hidden="true">↗</b></span>
            <h3>Device catalog</h3>
            <p>Curate device reference data for the counter.</p>
            <p class="rs-card-stat {{ $metrics['draft_catalog'] > 0 ? 'is-alert' : '' }}">
                {{ $metrics['published_catalog'] }} published · {{ $metrics['draft_catalog'] }} draft
            </p>
        </a>

        <a href="{{ route('filament.platform.resources.catalog-images.index') }}">
            <span>04 <b aria-hidden="true">↗</b></span>
            <h3>Catalog media</h3>
            <p>Review images, attribution, and usage permissions.</p>
            <p class="rs-card-stat">{{ $metrics['active_images'] }} active {{ \Illuminate\Support\Str::plural('image', $metrics['active_images']) }}</p>
        </a>

        <a href="{{ route('filament.platform.pages.settings') }}">
            <span>05 <b aria-hidden="true">↗</b></span>
            <h3>Platform settings</h3>
            <p>Review operational readiness and runtime configuration.</p>
            <p class="rs-card-stat">Environment &amp; ops</p>
        </a>

        <a href="{{ url('/account') }}">
            <span>06 <b aria-hidden="true">↗</b></span>
            <h3>Account &amp; counter</h3>
            <p>Switch back to your personal account or counter view.</p>
            <p class="rs-card-stat">Signed-in session</p>
        </a>
    </div>

    {{ $this->content }}
</x-filament-panels::page>
