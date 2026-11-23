<x-filament-panels::page>
    <form wire:submit="issue" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" class="rs-touch-btn">
            Create staff invitation
        </x-filament::button>
    </form>

    @if ($invitationUrl)
        <x-filament::section>
            <x-slot name="heading">
                Copy this invitation link now
            </x-slot>

            @if ($lastInvitedEmail)
                <p class="text-sm font-medium text-gray-900">
                    For {{ $lastInvitedEmail }} · {{ $lastInvitedRole }}@if ($lastInvitedBranches) ({{ $lastInvitedBranches }})@endif
                </p>
            @endif

            <p class="mt-1 text-sm text-gray-600">
                This link is shown once and expires in 48 hours. Share it only with the invited staff member.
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
                <label for="staff-invitation-url" class="sr-only">Staff invitation link</label>
                <input
                    id="staff-invitation-url"
                    x-ref="urlInput"
                    type="text"
                    readonly
                    value="{{ $invitationUrl }}"
                    onclick="this.select()"
                >
                <button type="button" x-on:click="copyLink()" class="rs-copy-btn">
                    <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                </button>
                <span class="sr-only" aria-live="polite" x-text="copied ? 'Invitation link copied to clipboard.' : ''"></span>
            </div>
        </x-filament::section>
    @endif

    @php($pending = $this->pendingInvitations())
    <x-filament::section>
        <x-slot name="heading">
            Pending staff invitations
        </x-slot>

        @if ($pending === [])
            <p class="text-sm text-gray-600">No unredeemed staff invitations are currently waiting.</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm">
                @foreach ($pending as $invite)
                    <li wire:key="pending-invite-{{ $invite['id'] }}" class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900 break-all">{{ $invite['email'] }}</p>
                            <p class="text-xs text-gray-600">
                                {{ $invite['role'] }} · {{ $invite['branches'] }} · Expires {{ $invite['expires_at'] }}
                            </p>
                        </div>
                        <x-filament::button
                            color="danger"
                            outlined
                            class="rs-touch-btn shrink-0"
                            wire:click="revokeInvitation('{{ $invite['id'] }}')"
                        >
                            Revoke
                        </x-filament::button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
