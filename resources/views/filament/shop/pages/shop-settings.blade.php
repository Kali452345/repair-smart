<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" class="rs-touch-btn">
            Save branding
        </x-filament::button>
    </form>

    @php($currentLogo = $this->currentLogoUrl())
    @php($previewName = $this->previewShopName())
    @php($previewColor = $this->previewBrandColor())
    @php($contrast = $this->brandContrastInfo())

    <x-filament::section>
        <x-slot name="heading">
            Public tracking preview
        </x-slot>

        <div class="rs-brand-preview">
            <div class="rs-brand-preview-bar" style="background-color: {{ $previewColor }}"></div>
            <div class="rs-brand-preview-body">
                @if ($currentLogo)
                    <img
                        src="{{ $currentLogo }}"
                        alt="{{ $previewName }} logo"
                        class="h-11 w-11 rounded-lg border border-gray-200 bg-white object-contain p-1"
                    >
                @else
                    <span class="rs-brand-preview-mark" style="--shop-brand: {{ $previewColor }}" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($previewName, 0, 1)) }}
                    </span>
                @endif
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">Repair status</p>
                    <p class="truncate text-base font-semibold text-gray-900">{{ $previewName }}</p>
                </div>
            </div>
        </div>

        @if ($contrast['low_contrast'])
            <p role="status" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                The selected accent color ({{ $previewColor }}, {{ $contrast['ratio'] }}:1 against ivory) is pale and may blend into light public pages. Choose a darker accent for better visibility.
            </p>
        @else
            <p class="mt-3 text-xs text-gray-600">
                Accent color {{ $previewColor }} has {{ $contrast['ratio'] }}:1 contrast against the light tracking background.
            </p>
        @endif
    </x-filament::section>

    @if ($currentLogo)
        <x-filament::section>
            <x-slot name="heading">
                Current public logo
            </x-slot>

            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                <div class="rs-logo-preview-stage">
                    <img
                        src="{{ $currentLogo }}"
                        alt="Shop logo"
                        class="h-24 w-24 object-contain"
                    >
                </div>

                <div class="space-y-2">
                    <p class="text-sm text-gray-600">
                        Shown on your public shop landing page and customer tracking header.
                    </p>
                    <x-filament::button
                        color="danger"
                        outlined
                        class="rs-touch-btn"
                        wire:click="removeLogo"
                    >
                        Remove logo
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
