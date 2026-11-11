<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Rotate or revoke a public link</x-slot>

        <p class="text-sm text-gray-500">
            Rotating stops the old link immediately and creates a replacement. Revoking leaves the repair
            without a public link until you rotate again.
        </p>
    </x-filament::section>

    @if ($message)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ $message }}
        </div>
    @endif

    @if ($newTrackingUrl)
        <x-filament::section>
            <x-slot name="heading">Copy the new link now</x-slot>

            <p class="text-sm text-gray-500">This link is shown once on this page.</p>

            <input
                type="text"
                readonly
                value="{{ $newTrackingUrl }}"
                onclick="this.select()"
                class="mt-3 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-sm text-gray-900"
            >
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">Recent repairs</x-slot>

        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                        <th class="py-2 pr-4">Reference</th>
                        <th class="py-2 pr-4">Device</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4">Version</th>
                        <th class="py-2 pr-4">Link</th>
                        <th class="py-2 pr-4">SMS</th>
                        <th class="py-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($repairs as $repair)
                        <tr wire:key="repair-{{ $repair['id'] }}">
                            <td class="py-3 pr-4 font-medium text-gray-900">{{ $repair['reference'] }}</td>
                            <td class="py-3 pr-4 text-gray-600">{{ $repair['device_summary'] }}</td>
                            <td class="py-3 pr-4 text-gray-600">{{ $repair['status'] }}</td>
                            <td class="py-3 pr-4 text-gray-600">{{ $repair['version'] }}</td>
                            <td class="py-3 pr-4">
                                @if ($repair['has_current'])
                                    <span class="text-green-700">Active</span>
                                @else
                                    <span class="text-gray-500">None</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4">
                                @if ($repair['sms_issue'])
                                    <span class="font-medium text-amber-700">{{ ucfirst($repair['sms_issue']['state']) }}</span>
                                    <p class="mt-1 text-xs text-gray-500">{{ $repair['sms_issue']['error_code'] }}</p>
                                    @if ($repair['sms_issue']['error_message'])
                                        <p class="mt-1 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($repair['sms_issue']['error_message'], 80) }}</p>
                                    @endif
                                @elseif ($repair['sms_status'])
                                    <span class="{{ in_array($repair['sms_status'], ['delivered', 'accepted'], true) ? 'text-green-700' : 'text-gray-600' }}">
                                        {{ $repair['sms_status_label'] }}
                                    </span>
                                    @if ($repair['sms_delivered_at'])
                                        <p class="mt-1 text-xs text-gray-500">{{ $repair['sms_delivered_at'] }}</p>
                                    @endif
                                    @if ($repair['sms_queued'] > 0 && in_array($repair['sms_status'], ['pending', 'retry_wait'], true))
                                        <span class="ml-1 text-gray-500">({{ $repair['sms_queued'] }} queued)</span>
                                    @endif
                                @elseif ($repair['sms_enabled'])
                                    <span class="text-green-700">On</span>
                                    @if ($repair['sms_queued'] > 0)
                                        <span class="ml-1 text-gray-500">({{ $repair['sms_queued'] }} queued)</span>
                                    @endif
                                @else
                                    <span class="text-gray-500">Off</span>
                                @endif
                            </td>
                            <td class="py-3">
                                <div class="flex flex-wrap gap-2">
                                    <x-filament::button
                                        size="sm"
                                        color="warning"
                                        wire:click="rotate('{{ $repair['id'] }}')"
                                        wire:confirm="Rotate this repair's tracking link? The old link will stop working."
                                    >
                                        Rotate
                                    </x-filament::button>

                                    @if ($repair['has_current'])
                                        <x-filament::button
                                            size="sm"
                                            color="danger"
                                            wire:click="revoke('{{ $repair['id'] }}')"
                                            wire:confirm="Revoke this repair's tracking link?"
                                        >
                                            Revoke
                                        </x-filament::button>
                                    @endif

                                    @if ($repair['sms_issue'] && $repair['sms_issue']['state'] === 'ambiguous')
                                        <x-filament::button
                                            size="sm"
                                            color="warning"
                                            wire:click="retrySms('{{ $repair['sms_issue']['id'] }}')"
                                            wire:confirm="Approve one more send attempt for this ambiguous SMS?"
                                        >
                                            Retry SMS
                                        </x-filament::button>

                                        <x-filament::button
                                            size="sm"
                                            color="danger"
                                            wire:click="markSmsFailed('{{ $repair['sms_issue']['id'] }}')"
                                            wire:confirm="Close this ambiguous SMS as failed after review?"
                                        >
                                            Mark failed
                                        </x-filament::button>
                                    @endif

                                    @if ($repair['sms_enabled'] || $repair['sms_queued'] > 0)
                                        <x-filament::button
                                            size="sm"
                                            color="gray"
                                            wire:click="disableSms('{{ $repair['id'] }}')"
                                            wire:confirm="Turn off all future SMS for this repair and suppress unsent messages?"
                                        >
                                            Turn off SMS
                                        </x-filament::button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-4 text-sm text-gray-500">No repairs yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
