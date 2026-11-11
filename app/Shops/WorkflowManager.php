<?php

namespace App\Shops;

use App\Audit\AuditLogger;
use App\Enums\SmsDeliveryState;
use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\SmsOutboxMessage;
use App\Models\User;
use App\Sms\SmsIntentRecorder;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class WorkflowManager
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<int, array{key: string, staff_label: string, public_label: string}>  $statuses
     */
    public function update(
        Shop $shop,
        bool $collectionSmsEnabled,
        array $statuses,
        ?User $actor = null,
    ): ShopSettings {
        $validated = Validator::make(
            ['statuses' => $statuses],
            [
                'statuses' => ['required', 'array'],
                'statuses.*.key' => ['required', 'string', 'max:40'],
                'statuses.*.staff_label' => ['required', 'string', 'max:80'],
                'statuses.*.public_label' => ['required', 'string', 'max:80'],
            ],
        )->validate();

        return DB::transaction(function () use ($shop, $collectionSmsEnabled, $validated, $actor): ShopSettings {
            return $this->tenantContext->run($shop->id, function () use ($shop, $collectionSmsEnabled, $validated, $actor): ShopSettings {
                $settings = ShopSettings::query()
                    ->where('shop_id', $shop->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existing = RepairStatus::query()
                    ->where('shop_id', $shop->id)
                    ->get()
                    ->keyBy('key');

                $submitted = collect($validated['statuses'])->keyBy('key');

                if ($submitted->count() !== $existing->count()
                    || $submitted->keys()->sort()->values()->all() !== $existing->keys()->sort()->values()->all()) {
                    throw ValidationException::withMessages([
                        'statuses' => 'Submit the full stable status dictionary without changing its keys.',
                    ]);
                }

                foreach ($submitted as $key => $row) {
                    $status = $existing->get($key);
                    $status->staff_label = $row['staff_label'];
                    $status->public_label = $row['public_label'];
                    $status->save();
                }

                $wasCollectionSmsEnabled = (bool) $settings->collection_sms_enabled;
                $settings->collection_sms_enabled = $collectionSmsEnabled;
                $settings->revision++;
                $settings->save();

                $suppressed = $wasCollectionSmsEnabled && ! $collectionSmsEnabled
                    ? $this->suppressUnsentCollectionMessages($shop)
                    : 0;

                $this->auditLogger->record(
                    action: 'shop.workflow.updated',
                    shop: $shop,
                    actor: $actor,
                    targetType: 'shop',
                    targetId: $shop->id,
                    changedFields: $suppressed > 0
                        ? ['collection_sms_enabled', 'status_labels', 'revision', 'sms_outbox']
                        : ['collection_sms_enabled', 'status_labels', 'revision'],
                    summary: 'Updated shop workflow labels and SMS preference.',
                );

                return $settings;
            });
        });
    }

    private function suppressUnsentCollectionMessages(Shop $shop): int
    {
        $messages = SmsOutboxMessage::query()
            ->where('shop_id', $shop->id)
            ->where('event_type', SmsIntentRecorder::READY_FOR_COLLECTION)
            ->whereIn('state', [
                SmsDeliveryState::Pending->value,
                SmsDeliveryState::RetryWait->value,
            ])
            ->lockForUpdate()
            ->get();

        foreach ($messages as $message) {
            $message->state = SmsDeliveryState::Suppressed;
            $message->next_attempt_at = null;
            $message->send_lease_expires_at = null;
            $message->send_lease_owner = null;
            $message->suppressed_at = now();
            $message->suppression_reason = SmsIntentRecorder::SUPPRESS_COLLECTION_DISABLED;
            $message->save();
        }

        return $messages->count();
    }
}
