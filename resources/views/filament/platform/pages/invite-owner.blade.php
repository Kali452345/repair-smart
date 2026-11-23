<x-filament-panels::page>
    <form wire:submit="issue" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" class="rs-touch-btn">
            Create invitation
        </x-filament::button>
    </form>

    @if ($invitationUrl)
        <x-filament::section>
            <x-slot name="heading">
                Copy this invitation link now
            </x-slot>

            @if ($lastInvitedEmail)
                <p class="text-sm font-medium text-gray-900">
                    For {{ $lastInvitedEmail }}@if ($lastInvitedShop) · {{ $lastInvitedShop }}@endif
                </p>
            @endif

            <p class="mt-1 text-sm text-gray-600">
                This link is shown once and expires in 48 hours. Share it only with the invited owner.
            </p>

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
                <label for="owner-invitation-url" class="sr-only">Owner invitation link</label>
                <input
                    id="owner-invitation-url"
                    x-ref="urlInput"
                    type="text"
                    readonly
                    value="{{ $invitationUrl }}"
                    onclick="this.select()"
                >
                <button type="button" x-on:click="copyLink()" class="rs-copy-btn">
                    <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                </button>
                <span class="sr-only" aria-live="polite" x-text="copied ? 'Owner invitation link copied to clipboard.' : ''"></span>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
