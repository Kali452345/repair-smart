<x-filament-panels::page>
    <form wire:submit="issue" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">
            Create staff invitation
        </x-filament::button>
    </form>

    @if ($invitationUrl)
        <x-filament::section>
            <x-slot name="heading">
                Copy this invitation link now
            </x-slot>

            <p class="text-sm text-gray-500">
                This link is shown once. Share it only with the invited staff member.
            </p>

            <input
                type="text"
                readonly
                value="{{ $invitationUrl }}"
                onclick="this.select()"
                class="mt-3 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-sm text-gray-900"
            >
        </x-filament::section>
    @endif
</x-filament-panels::page>
