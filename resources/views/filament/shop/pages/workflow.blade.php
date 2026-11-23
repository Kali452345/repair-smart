<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" class="rs-touch-btn">
            Save workflow labels
        </x-filament::button>
    </form>

    <x-filament::section>
        <x-slot name="heading">
            Saved label preview
        </x-slot>

        <p class="mb-3 text-sm text-gray-600">
            How each saved stage appears to counter staff versus customers on the public tracking page.
        </p>

        <div class="divide-y divide-gray-200 text-sm">
            @foreach ($this->previewStatuses() as $status)
                <div class="flex flex-col gap-1 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="font-medium text-gray-900">{{ $status['staff_label'] }}</span>
                        <span class="ml-2 font-mono text-xs text-gray-500">{{ $status['key'] }}</span>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-800">
                        Public: {{ $status['public_label'] }}
                    </span>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-panels::page>
