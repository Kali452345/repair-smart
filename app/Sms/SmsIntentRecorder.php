<?php

namespace App\Sms;

use App\Enums\SmsDeliveryState;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Models\ShopSettings;
use App\Models\SmsOutboxMessage;
use App\Tenancy\TenantContext;

/**
 * Records delivery intent inside the repair write transaction. Eligibility is
 * checked before insert; ineligible ready events record a suppression reason,
 * while intake without consent/recipient records nothing at all.
 */
final class SmsIntentRecorder
{
    public const INTAKE = 'intake';

    public const STATUS_UPDATE = 'status_update';

    public const READY_FOR_COLLECTION = 'ready_for_collection';

    public const SUPPRESS_COLLECTION_DISABLED = 'collection_sms_disabled';

    public const SUPPRESS_NO_TRACKING_LINK = 'no_tracking_link';

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function recordIntake(
        Repair $repair,
        RepairStatusEvent $event,
        ?string $trackingUrl,
    ): ?SmsOutboxMessage {
        return $this->tenantContext->run($repair->shop_id, function () use ($repair, $event, $trackingUrl): ?SmsOutboxMessage {
            if (! $this->canSend($repair)) {
                return null;
            }

            return $this->firstOrCreate(
                repair: $repair,
                event: $event,
                eventKey: self::INTAKE,
                trackingUrl: $trackingUrl,
                suppressionReason: null,
            );
        });
    }

    public function recordReady(
        Repair $repair,
        RepairStatusEvent $event,
        ?string $trackingUrl,
    ): ?SmsOutboxMessage {
        return $this->tenantContext->run($repair->shop_id, function () use ($repair, $event, $trackingUrl): ?SmsOutboxMessage {
            if (! $this->canSend($repair)) {
                return null;
            }

            $settings = ShopSettings::query()
                ->where('shop_id', $repair->shop_id)
                ->first();

            $suppressionReason = match (true) {
                ! ($settings?->collection_sms_enabled ?? true) => self::SUPPRESS_COLLECTION_DISABLED,
                $trackingUrl === null || $trackingUrl === '' => self::SUPPRESS_NO_TRACKING_LINK,
                default => null,
            };

            return $this->firstOrCreate(
                repair: $repair,
                event: $event,
                eventKey: self::READY_FOR_COLLECTION,
                trackingUrl: $trackingUrl,
                suppressionReason: $suppressionReason,
            );
        });
    }

    public function recordStatusUpdate(
        Repair $repair,
        RepairStatusEvent $event,
        ?string $trackingUrl,
    ): ?SmsOutboxMessage {
        return $this->tenantContext->run($repair->shop_id, function () use ($repair, $event, $trackingUrl): ?SmsOutboxMessage {
            if (! $this->canSend($repair)) {
                return null;
            }

            $suppressionReason = ($trackingUrl === null || $trackingUrl === '')
                ? self::SUPPRESS_NO_TRACKING_LINK
                : null;

            return $this->firstOrCreate(
                repair: $repair,
                event: $event,
                eventKey: self::STATUS_UPDATE.':'.$event->repair_version,
                trackingUrl: $trackingUrl,
                suppressionReason: $suppressionReason,
                eventType: self::STATUS_UPDATE,
                statusLabel: $event->public_label,
            );
        });
    }

    private function canSend(Repair $repair): bool
    {
        return $repair->sms_opt_in && filled($repair->sms_recipient_phone);
    }

    private function firstOrCreate(
        Repair $repair,
        RepairStatusEvent $event,
        string $eventKey,
        ?string $trackingUrl,
        ?string $suppressionReason,
        ?string $eventType = null,
        ?string $statusLabel = null,
    ): SmsOutboxMessage {
        $type = $eventType ?? $eventKey;

        $existing = SmsOutboxMessage::query()
            ->where('shop_id', $repair->shop_id)
            ->where('repair_id', $repair->id)
            ->where('event_key', $eventKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        $suppressed = $suppressionReason !== null;

        $payload = $suppressed
            ? ['template_key' => $type]
            : array_filter([
                'template_key' => $type,
                'shop_name' => $repair->shop?->name,
                'tracking_url' => $trackingUrl,
                'status_label' => $statusLabel,
            ], fn ($value): bool => $value !== null && $value !== '');

        $message = SmsOutboxMessage::create([
            'shop_id' => $repair->shop_id,
            'branch_id' => $repair->branch_id,
            'repair_id' => $repair->id,
            'repair_status_event_id' => $event->id,
            'event_key' => $eventKey,
            'event_type' => $type,
            'state' => $suppressed ? SmsDeliveryState::Suppressed : SmsDeliveryState::Pending,
            'attempts' => 0,
            'next_attempt_at' => $suppressed ? null : now(),
            'recipient' => $suppressed ? null : $repair->sms_recipient_phone,
            'payload' => $payload,
            'suppressed_at' => $suppressed ? now() : null,
            'suppression_reason' => $suppressionReason,
        ]);

        if (! $suppressed) {
            ProcessSmsOutboxMessage::dispatch($repair->shop_id, $message->id)->afterCommit();
        }

        return $message;
    }
}
