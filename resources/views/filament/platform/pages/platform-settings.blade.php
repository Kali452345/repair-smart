<x-filament-panels::page>
    @php($snapshot = $this->operationalSnapshot())

    <x-filament::section>
        <x-slot name="heading">
            Platform operations summary
        </x-slot>

        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Active shops</dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ $snapshot['enabled_shops'] }}</dd>
                <dd class="mt-1 text-xs text-gray-600">{{ $snapshot['suspended_shops'] }} suspended</dd>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Pending owner invites</dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ $snapshot['pending_owner_invites'] }}</dd>
                <dd class="mt-1 text-xs text-gray-600">Unexpired single-use links</dd>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Device catalog</dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ $snapshot['published_catalog'] }}</dd>
                <dd class="mt-1 text-xs text-gray-600">{{ $snapshot['draft_catalog'] }} drafts awaiting review</dd>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Catalog media</dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ $snapshot['active_images'] }}</dd>
                <dd class="mt-1 text-xs text-gray-600">{{ $snapshot['taken_down_images'] }} taken down</dd>
            </div>
        </dl>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">
            Runtime configuration &amp; shortcuts
        </x-slot>

        <dl class="divide-y divide-gray-200 text-sm">
            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                <dt class="font-medium text-gray-600">Canonical app URL</dt>
                <dd class="font-mono text-gray-900 break-all">{{ $snapshot['app_url'] }}</dd>
            </div>
            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                <dt class="font-medium text-gray-600">Shop display timezone</dt>
                <dd class="font-mono text-gray-900">{{ $snapshot['shop_timezone'] }}</dd>
            </div>
        </dl>

        <div class="mt-4 flex flex-wrap gap-3">
            <x-filament::button tag="a" href="{{ route('filament.platform.resources.shops.index') }}" class="rs-touch-btn">
                Manage shops
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ route('filament.platform.pages.invite-owner') }}" class="rs-touch-btn">
                Invite owner
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ route('filament.platform.resources.device-catalog.index') }}" class="rs-touch-btn">
                Device catalog
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/account') }}" class="rs-touch-btn">
                Your account
            </x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
