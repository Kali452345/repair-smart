<?php

namespace App\Filament\Shop\Pages;

use App\Enums\SmsDeliveryState;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairTrackingToken;
use App\Models\Shop;
use App\Models\SmsOutboxMessage;
use App\Sms\RepairSmsPreferences;
use App\Sms\SmsReconciliation;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingLinks as TrackingLinkBuilder;
use App\Tracking\TrackingTokenManager;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;

class TrackingLinks extends Page
{
    protected static ?string $navigationLabel = 'Tracking links';

    protected static ?string $title = 'Tracking links';

    protected static ?string $slug = 'tracking-links';

    protected string $view = 'filament.shop.pages.tracking-links';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $repairs = [];

    public ?string $newTrackingUrl = null;

    public ?string $newTrackingReference = null;

    public ?string $message = null;

    public string $search = '';

    public string $filter = 'all';

    public ?string $confirmAction = null;

    public ?string $confirmTargetId = null;

    public ?string $confirmTitle = null;

    public ?string $confirmBody = null;

    public ?string $confirmButtonLabel = null;

    public string $confirmColor = 'warning';

    public function mount(): void
    {
        $this->loadRepairs();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function visibleRepairs(): array
    {
        $term = mb_strtolower(trim($this->search));

        return array_values(array_filter($this->repairs, function (array $repair) use ($term): bool {
            $matchesFilter = match ($this->filter) {
                'active_link' => (bool) ($repair['has_current'] ?? false),
                'sms_issue' => ($repair['sms_issue'] ?? null) !== null,
                'sms_on' => (bool) ($repair['sms_enabled'] ?? false),
                default => true,
            };

            if (! $matchesFilter) {
                return false;
            }

            if ($term === '') {
                return true;
            }

            $haystack = mb_strtolower(implode(' ', [
                (string) ($repair['reference'] ?? ''),
                (string) ($repair['branch_name'] ?? ''),
                (string) ($repair['device_summary'] ?? ''),
                (string) ($repair['status'] ?? ''),
            ]));

            return str_contains($haystack, $term);
        }));
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filter = 'all';
    }

    public function requestConfirm(string $action, string $targetId, string $reference = ''): void
    {
        $config = match ($action) {
            'rotate' => [
                'title' => $reference !== '' ? "Rotate link for {$reference}?" : 'Rotate tracking link?',
                'body' => 'The existing public tracking link will stop working immediately and a new one-time link will be created.',
                'label' => 'Rotate link',
                'color' => 'warning',
            ],
            'revoke' => [
                'title' => $reference !== '' ? "Revoke link for {$reference}?" : 'Revoke tracking link?',
                'body' => 'Customers will no longer be able to open the current tracking link until you rotate a replacement.',
                'label' => 'Revoke link',
                'color' => 'danger',
            ],
            'retrySms' => [
                'title' => $reference !== '' ? "Retry SMS for {$reference}?" : 'Approve SMS retry?',
                'body' => 'Approve one more send attempt for this ambiguous SMS delivery.',
                'label' => 'Approve retry',
                'color' => 'warning',
            ],
            'markSmsFailed' => [
                'title' => $reference !== '' ? "Mark SMS failed for {$reference}?" : 'Close SMS as failed?',
                'body' => 'Close this ambiguous SMS as failed after review so no further automatic send attempts run.',
                'label' => 'Mark failed',
                'color' => 'danger',
            ],
            'disableSms' => [
                'title' => $reference !== '' ? "Turn off SMS for {$reference}?" : 'Turn off repair SMS?',
                'body' => 'Future SMS notifications for this repair will be turned off and any unsent queued messages will be suppressed.',
                'label' => 'Turn off SMS',
                'color' => 'danger',
            ],
            default => null,
        };

        if ($config === null) {
            return;
        }

        $this->confirmAction = $action;
        $this->confirmTargetId = $targetId;
        $this->confirmTitle = $config['title'];
        $this->confirmBody = $config['body'];
        $this->confirmButtonLabel = $config['label'];
        $this->confirmColor = $config['color'];
    }

    public function cancelConfirm(): void
    {
        $this->confirmAction = null;
        $this->confirmTargetId = null;
        $this->confirmTitle = null;
        $this->confirmBody = null;
        $this->confirmButtonLabel = null;
        $this->confirmColor = 'warning';
    }

    public function executeConfirm(): void
    {
        $action = $this->confirmAction;
        $targetId = $this->confirmTargetId;
        $this->cancelConfirm();

        if (! is_string($action) || ! is_string($targetId) || $targetId === '') {
            return;
        }

        match ($action) {
            'rotate' => $this->rotate($targetId),
            'revoke' => $this->revoke($targetId),
            'retrySms' => $this->retrySms($targetId),
            'markSmsFailed' => $this->markSmsFailed($targetId),
            'disableSms' => $this->disableSms($targetId),
            default => null,
        };
    }

    public function rotate(string $repairId): void
    {
        $repair = $this->findRepair($repairId);
        $tenant = $this->tenant();

        try {
            $issued = app(TrackingTokenManager::class)->rotate($repair, auth()->user());
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Only an owner can rotate tracking links.')->send();

            return;
        }

        $this->newTrackingUrl = app(TrackingLinkBuilder::class)->url($tenant, $issued->token);
        $this->newTrackingReference = $repair->reference;
        $this->message = "The old link for {$repair->reference} no longer works. Share the new link now; it is shown once.";
        $this->loadRepairs();

        Notification::make()->success()->title('Tracking link rotated')->send();
    }

    public function disableSms(string $repairId): void
    {
        $repair = $this->findRepair($repairId);

        try {
            $suppressed = app(RepairSmsPreferences::class)->optOut($repair, auth()->user());
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Only an owner can turn off repair SMS.')->send();

            return;
        }

        $this->message = $suppressed > 0
            ? "Future SMS is off for this repair. {$suppressed} unsent ".($suppressed === 1 ? 'message was' : 'messages were').' suppressed.'
            : 'Future SMS is off for this repair.';
        $this->loadRepairs();

        Notification::make()->success()->title('Future SMS turned off')->send();
    }

    public function retrySms(string $messageId): void
    {
        $message = $this->findMessage($messageId);

        try {
            $approved = app(SmsReconciliation::class)->retry($message, auth()->user());
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Only an owner can reconcile SMS delivery.')->send();

            return;
        }

        $this->message = $approved
            ? 'SMS retry approved. The worker will make one more attempt.'
            : 'This SMS is no longer ambiguous.';
        $this->loadRepairs();

        Notification::make()->success()->title($approved ? 'SMS retry approved' : 'No change')->send();
    }

    public function markSmsFailed(string $messageId): void
    {
        $message = $this->findMessage($messageId);

        try {
            $closed = app(SmsReconciliation::class)->markFailed($message, auth()->user());
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Only an owner can reconcile SMS delivery.')->send();

            return;
        }

        $this->message = $closed
            ? 'Ambiguous SMS closed as failed after review.'
            : 'This SMS is no longer ambiguous.';
        $this->loadRepairs();

        Notification::make()->success()->title($closed ? 'SMS closed as failed' : 'No change')->send();
    }

    public function revoke(string $repairId): void
    {
        $repair = $this->findRepair($repairId);

        try {
            $revoked = app(TrackingTokenManager::class)->revoke($repair, auth()->user());
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Only an owner can revoke tracking links.')->send();

            return;
        }

        $this->newTrackingUrl = null;
        $this->newTrackingReference = null;
        $this->message = $revoked
            ? "The public tracking link for {$repair->reference} no longer works."
            : 'This repair has no active tracking link.';
        $this->loadRepairs();

        Notification::make()->success()->title($revoked ? 'Tracking link revoked' : 'No active link')->send();
    }

    private function loadRepairs(): void
    {
        $tenant = $this->tenant();

        $this->repairs = app(TenantContext::class)->run($tenant->id, function () use ($tenant): array {
            $statusLabels = RepairStatus::query()
                ->where('shop_id', $tenant->id)
                ->pluck('staff_label', 'key');

            $repairs = Repair::query()
                ->where('shop_id', $tenant->id)
                ->with(['device', 'branch'])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            $current = RepairTrackingToken::query()
                ->where('shop_id', $tenant->id)
                ->whereIn('repair_id', $repairs->pluck('id')->all())
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->pluck('repair_id')
                ->all();

            $queuedSms = SmsOutboxMessage::query()
                ->where('shop_id', $tenant->id)
                ->whereIn('repair_id', $repairs->pluck('id')->all())
                ->whereIn('state', [
                    SmsDeliveryState::Pending->value,
                    SmsDeliveryState::RetryWait->value,
                ])
                ->selectRaw('repair_id, count(*) as aggregate')
                ->groupBy('repair_id')
                ->pluck('aggregate', 'repair_id');

            $smsRows = SmsOutboxMessage::query()
                ->where('shop_id', $tenant->id)
                ->whereIn('repair_id', $repairs->pluck('id')->all())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get();
            $smsLatest = $smsRows->unique('repair_id')->keyBy('repair_id');
            $smsIssues = $smsRows
                ->filter(fn (SmsOutboxMessage $message): bool => in_array(
                    $message->state,
                    [SmsDeliveryState::Failed, SmsDeliveryState::Ambiguous],
                    true,
                ))
                ->unique('repair_id')
                ->keyBy('repair_id');

            return $repairs->map(fn (Repair $repair): array => [
                'id' => $repair->id,
                'reference' => $repair->reference,
                'branch_name' => $repair->branch?->name ?? 'Branch',
                'device_summary' => trim(($repair->device?->make ?? '').' '.($repair->device?->model ?? '')) ?: 'Device',
                'status' => $statusLabels[$repair->status_key] ?? $repair->status_key,
                'version' => $repair->version,
                'has_current' => in_array($repair->id, $current, true),
                'sms_enabled' => (bool) $repair->sms_opt_in,
                'sms_queued' => (int) ($queuedSms[$repair->id] ?? 0),
                'sms_status' => ($latest = $smsLatest->get($repair->id))?->state->value,
                'sms_status_label' => match ($latest?->state) {
                    SmsDeliveryState::Pending => 'Queued',
                    SmsDeliveryState::RetryWait => 'Retry queued',
                    SmsDeliveryState::Sending => 'Sending',
                    SmsDeliveryState::Accepted => 'Accepted',
                    SmsDeliveryState::Delivered => 'Delivered',
                    SmsDeliveryState::Failed => 'Failed',
                    SmsDeliveryState::Ambiguous => 'Ambiguous',
                    SmsDeliveryState::Suppressed => 'Suppressed',
                    default => null,
                },
                'sms_delivered_at' => $latest?->delivered_at?->format('j M Y, H:i'),
                'sms_issue' => ($issue = $smsIssues->get($repair->id)) ? [
                    'id' => $issue->id,
                    'state' => $issue->state->value,
                    'error_code' => $issue->last_error_code,
                    'error_message' => $issue->last_error_message,
                ] : null,
                'updated_at' => $repair->updated_at?->format('j M Y, H:i'),
            ])->all();
        });
    }

    private function findMessage(string $messageId): SmsOutboxMessage
    {
        $tenant = $this->tenant();

        return app(TenantContext::class)->run(
            $tenant->id,
            fn () => SmsOutboxMessage::query()
                ->where('shop_id', $tenant->id)
                ->whereKey($messageId)
                ->firstOrFail(),
        );
    }

    private function findRepair(string $repairId): Repair
    {
        $tenant = $this->tenant();

        return app(TenantContext::class)->run(
            $tenant->id,
            fn () => Repair::query()
                ->where('shop_id', $tenant->id)
                ->whereKey($repairId)
                ->firstOrFail(),
        );
    }

    private function tenant(): Shop
    {
        $tenant = Filament::getTenant();

        abort_unless($tenant instanceof Shop, 404);

        return $tenant;
    }
}
