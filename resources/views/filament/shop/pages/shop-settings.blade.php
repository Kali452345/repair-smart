<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">
            Save branding
        </x-filament::button>
    </form>

    @php($currentLogo = $this->currentLogoUrl())

    @if ($currentLogo)
        <x-filament::section>
            <x-slot name="heading">
                Current public logo
            </x-slot>

            <img
                src="{{ $currentLogo }}"
                alt="Shop logo"
                class="h-24 w-24 rounded-lg border border-gray-200 object-contain"
            >
        </x-filament::section>
    @endif
</x-filament-panels::page>
