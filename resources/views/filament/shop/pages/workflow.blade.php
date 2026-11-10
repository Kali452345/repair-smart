<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">
            Save workflow labels
        </x-filament::button>
    </form>

    <x-filament::section>
        <x-slot name="heading">
            Saved label preview
        </x-slot>

        <ul class="space-y-2 text-sm">
            @foreach ($this->previewStatuses() as $status)
                <li>
                    <span class="font-medium text-gray-900">{{ $status['staff_label'] }}</span>
                    <span class="text-gray-500">/ {{ $status['public_label'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-panels::page>
