<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Rotate or revoke a public link</x-slot>

        <p class="text-sm text-gray-600">
            Rotating stops the old link immediately and creates a replacement. Revoking leaves the repair
            without a public link until you rotate again.
        </p>
    </x-filament::section>

    @if ($message)
        <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ $message }}
        </div>
    @endif

    @if ($newTrackingUrl)
        <x-filament::section>
            <x-slot name="heading">
                Copy the new link{{ $newTrackingReference ? ' for '.$newTrackingReference : '' }} now
            </x-slot>

            <p class="text-sm text-gray-600">This link is shown once on this page.</p>

            <div
                x-data="{
                    copied: false,
                    copyLink() {
                        const input = this.$refs.urlInput;
                        if (navigator.clipboard?.writeText) {
                            navigator.clipboard.writeText(input.value).then(() => {
                                this.copied = true;
                                setTimeout(() => { this.copied = false; }, 2500);
                            }).catch(() => {
                                input.select();
                                document.execCommand?.('copy');
                            });
                        } else {
                            input.select();
                            document.execCommand?.('copy');
                            this.copied = true;
                            setTimeout(() => { this.copied = false; }, 2500);
                        }
                    }
                }"
                class="rs-copy-row"
            >
                <label for="new-tracking-url" class="sr-only">New public tracking link</label>
                <input
                    id="new-tracking-url"
                    x-ref="urlInput"
                    type="text"
                    readonly
                    value="{{ $newTrackingUrl }}"
                    onclick="this.select()"
                >
                <button type="button" x-on:click="copyLink()" class="rs-copy-btn">
                    <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                </button>
                <span class="sr-only" aria-live="polite" x-text="copied ? 'Tracking link copied to clipboard.' : ''"></span>
            </div>
        </x-filament::section>
    @endif

    @php($visibleRepairs = $this->visibleRepairs())

    <x-filament::section>
        <x-slot name="heading">Recent repairs</x-slot>

        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="tracking-search" class="mb-1 block text-xs font-medium text-gray-700">
                    Search reference, branch, or device
                </label>
                <input
                    id="tracking-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="e.g. BR1-0012 or Galaxy A15"
                    class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base text-gray-900 sm:text-sm"
                >
            </div>

            <div class="sm:w-52">
                <label for="tracking-filter" class="mb-1 block text-xs font-medium text-gray-700">
                    Filter
                </label>
                <select
                    id="tracking-filter"
                    wire:model.live="filter"
                    class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-base text-gray-900 sm:text-sm"
                >
                    <option value="all">All recent repairs</option>
                    <option value="active_link">Active link only</option>
                    <option value="sms_issue">SMS issues needing review</option>
                    <option value="sms_on">SMS enabled</option>
                </select>
            </div>

            @if ($search !== '' || $filter !== 'all')
                <x-filament::button
                    color="gray"
                    wire:click="clearFilters"
                    class="rs-touch-btn"
                >
                    Clear
                </x-filament::button>
            @endif
        </div>

        {{-- Mobile cards (< 640px): eliminates horizontal table scroll and keeps >= 44px touch targets --}}
        <div class="space-y-3 sm:hidden">
            @forelse ($visibleRepairs as $repair)
                <article
                    wire:key="repair-card-{{ $repair['id'] }}"
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">{{ $repair['reference'] }}</h3>
                            <p class="text-sm text-gray-600">{{ $repair['device_summary'] }}</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-800">
                            {{ $repair['branch_name'] }}
                        </span>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-2 border-t border-gray-100 pt-3 text-sm">
                        <div>
                            <dt class="text-xs text-gray-500">Status</dt>
                            <dd class="font-medium text-gray-900">{{ $repair['status'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Tracking link</dt>
                            <dd>
                                @if ($repair['has_current'])
                                    <span class="font-medium text-green-700">Active</span>
                                @else
                                    <span class="text-gray-500">None</span>
                                @endif
                            </dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-xs text-gray-500">SMS</dt>
                            <dd class="break-words">
                                @if ($repair['sms_issue'])
                                    <span class="font-medium text-amber-800">{{ ucfirst($repair['sms_issue']['state']) }}</span>
                                    @if ($repair['sms_issue']['error_code'])
                                        <span class="ml-1 text-xs text-gray-600">{{ $repair['sms_issue']['error_code'] }}</span>
                                    @endif
                                    @if ($repair['sms_issue']['error_message'])
                                        <p class="mt-1 text-xs text-gray-600">{{ \Illuminate\Support\Str::limit($repair['sms_issue']['error_message'], 80) }}</p>
                                    @endif
                                @elseif ($repair['sms_status'])
                                    <span class="{{ in_array($repair['sms_status'], ['delivered', 'accepted'], true) ? 'font-medium text-green-700' : 'text-gray-700' }}">
                                        {{ $repair['sms_status_label'] }}
                                    </span>
                                    @if ($repair['sms_delivered_at'])
                                        <span class="ml-1 text-xs text-gray-500">({{ $repair['sms_delivered_at'] }})</span>
                                    @endif
                                    @if ($repair['sms_queued'] > 0 && in_array($repair['sms_status'], ['pending', 'retry_wait'], true))
                                        <span class="ml-1 text-xs text-gray-500">({{ $repair['sms_queued'] }} queued)</span>
                                    @endif
                                @elseif ($repair['sms_enabled'])
                                    <span class="font-medium text-green-700">On</span>
                                    @if ($repair['sms_queued'] > 0)
                                        <span class="ml-1 text-xs text-gray-500">({{ $repair['sms_queued'] }} queued)</span>
                                    @endif
                                @else
                                    <span class="text-gray-500">Off</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-3 flex flex-wrap gap-2 border-t border-gray-100 pt-3">
                        <x-filament::button
                            color="warning"
                            class="rs-touch-btn flex-1"
                            wire:click="requestConfirm('rotate', '{{ $repair['id'] }}', '{{ $repair['reference'] }}')"
                        >
                            Rotate
                        </x-filament::button>

                        @if ($repair['has_current'])
                            <x-filament::button
                                color="danger"
                                class="rs-touch-btn flex-1"
                                wire:click="requestConfirm('revoke', '{{ $repair['id'] }}', '{{ $repair['reference'] }}')"
                            >
                                Revoke
                            </x-filament::button>
                        @endif

                        @if ($repair['sms_issue'] && $repair['sms_issue']['state'] === 'ambiguous')
                            <x-filament::button
                                color="warning"
                                class="rs-touch-btn"
                                wire:click="requestConfirm('retrySms', '{{ $repair['sms_issue']['id'] }}', '{{ $repair['reference'] }}')"
                            >
                                Retry SMS
                            </x-filament::button>

                            <x-filament::button
                                color="danger"
                                class="rs-touch-btn"
                                wire:click="requestConfirm('markSmsFailed', '{{ $repair['sms_issue']['id'] }}', '{{ $repair['reference'] }}')"
                            >
                                Mark failed
                            </x-filament::button>
                        @endif

                        @if ($repair['sms_enabled'] || $repair['sms_queued'] > 0)
                            <x-filament::button
                                color="gray"
                                class="rs-touch-btn"
                                wire:click="requestConfirm('disableSms', '{{ $repair['id'] }}', '{{ $repair['reference'] }}')"
                            >
                                Turn off SMS
                            </x-filament::button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600">
                    {{ $repairs === [] ? 'No repairs yet.' : 'No repairs match your search or filter.' }}
                </div>
            @endforelse
        </div>

        {{-- Desktop/tablet table (>= 640px) --}}
        <div class="hidden overflow-x-auto sm:block">
            <table class="w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Recent repairs, tracking links, and SMS delivery status</caption>
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-gray-600">
                        <th scope="col" class="py-2 pr-4">Reference</th>
                        <th scope="col" class="py-2 pr-4">Branch</th>
                        <th scope="col" class="py-2 pr-4">Device</th>
                        <th scope="col" class="py-2 pr-4">Status</th>
                        <th scope="col" class="py-2 pr-4">Link</th>
                        <th scope="col" class="py-2 pr-4">SMS</th>
                        <th scope="col" class="py-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($visibleRepairs as $repair)
                        <tr wire:key="repair-{{ $repair['id'] }}">
                            <td class="whitespace-nowrap py-3 pr-4 font-medium text-gray-900">{{ $repair['reference'] }}</td>
                            <td class="py-3 pr-4 text-gray-600">{{ $repair['branch_name'] }}</td>
                            <td class="py-3 pr-4 text-gray-700">{{ $repair['device_summary'] }}</td>
                            <td class="py-3 pr-4 text-gray-700">{{ $repair['status'] }}</td>
                            <td class="whitespace-nowrap py-3 pr-4">
                                @if ($repair['has_current'])
                                    <span class="font-medium text-green-700">Active</span>
                                @else
                                    <span class="text-gray-500">None</span>
                                @endif
                            </td>
                            <td class="max-w-xs py-3 pr-4 break-words">
                                @if ($repair['sms_issue'])
                                    <span class="font-medium text-amber-800">{{ ucfirst($repair['sms_issue']['state']) }}</span>
                                    @if ($repair['sms_issue']['error_code'])
                                        <p class="mt-1 text-xs text-gray-600">{{ $repair['sms_issue']['error_code'] }}</p>
                                    @endif
                                    @if ($repair['sms_issue']['error_message'])
                                        <p class="mt-1 text-xs text-gray-600">{{ \Illuminate\Support\Str::limit($repair['sms_issue']['error_message'], 80) }}</p>
                                    @endif
                                @elseif ($repair['sms_status'])
                                    <span class="{{ in_array($repair['sms_status'], ['delivered', 'accepted'], true) ? 'font-medium text-green-700' : 'text-gray-700' }}">
                                        {{ $repair['sms_status_label'] }}
                                    </span>
                                    @if ($repair['sms_delivered_at'])
                                        <p class="mt-1 text-xs text-gray-500">{{ $repair['sms_delivered_at'] }}</p>
                                    @endif
                                    @if ($repair['sms_queued'] > 0 && in_array($repair['sms_status'], ['pending', 'retry_wait'], true))
                                        <span class="ml-1 text-gray-500">({{ $repair['sms_queued'] }} queued)</span>
                                    @endif
                                @elseif ($repair['sms_enabled'])
                                    <span class="font-medium text-green-700">On</span>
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
                                        color="warning"
                                        class="rs-touch-btn"
                                        wire:click="requestConfirm('rotate', '{{ $repair['id'] }}', '{{ $repair['reference'] }}')"
                                    >
                                        Rotate
                                    </x-filament::button>

                                    @if ($repair['has_current'])
                                        <x-filament::button
                                            color="danger"
                                            class="rs-touch-btn"
                                            wire:click="requestConfirm('revoke', '{{ $repair['id'] }}', '{{ $repair['reference'] }}')"
                                        >
                                            Revoke
                                        </x-filament::button>
                                    @endif

                                    @if ($repair['sms_issue'] && $repair['sms_issue']['state'] === 'ambiguous')
                                        <x-filament::button
                                            color="warning"
                                            class="rs-touch-btn"
                                            wire:click="requestConfirm('retrySms', '{{ $repair['sms_issue']['id'] }}', '{{ $repair['reference'] }}')"
                                        >
                                            Retry SMS
                                        </x-filament::button>

                                        <x-filament::button
                                            color="danger"
                                            class="rs-touch-btn"
                                            wire:click="requestConfirm('markSmsFailed', '{{ $repair['sms_issue']['id'] }}', '{{ $repair['reference'] }}')"
                                        >
                                            Mark failed
                                        </x-filament::button>
                                    @endif

                                    @if ($repair['sms_enabled'] || $repair['sms_queued'] > 0)
                                        <x-filament::button
                                            color="gray"
                                            class="rs-touch-btn"
                                            wire:click="requestConfirm('disableSms', '{{ $repair['id'] }}', '{{ $repair['reference'] }}')"
                                        >
                                            Turn off SMS
                                        </x-filament::button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-sm text-gray-600">
                                {{ $repairs === [] ? 'No repairs yet.' : 'No repairs match your search or filter.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    @if ($confirmAction)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/50 p-4"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="tracking-confirm-title"
            aria-describedby="tracking-confirm-body"
            x-data
            x-on:keydown.escape.window="$wire.cancelConfirm()"
        >
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                <h2 id="tracking-confirm-title" class="text-lg font-semibold text-gray-900">
                    {{ $confirmTitle }}
                </h2>
                <p id="tracking-confirm-body" class="mt-2 text-sm leading-6 text-gray-600">
                    {{ $confirmBody }}
                </p>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-filament::button
                        color="gray"
                        class="rs-touch-btn"
                        wire:click="cancelConfirm"
                    >
                        Cancel
                    </x-filament::button>
                    <x-filament::button
                        :color="$confirmColor"
                        class="rs-touch-btn"
                        wire:click="executeConfirm"
                    >
                        {{ $confirmButtonLabel }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
