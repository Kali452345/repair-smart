<?php

namespace App\Finance;

use App\Audit\AuditLogger;
use App\Enums\SmsDeliveryState;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\Repair;
use App\Models\SmsOutboxMessage;
use App\Models\User;
use App\Sms\SmsTemplates;
use Illuminate\Validation\ValidationException;

final class QuoteMessages
{
    public const TYPE = 'repair_quote';

    public function preview(Repair $repair, string $quoteId, string $link): array
    {
        $message = SmsOutboxMessage::query()->where('repair_id', $repair->id)->where('event_key', self::TYPE.':'.$quoteId)->first();

        return [
            'body' => app(SmsTemplates::class)->render(self::TYPE, $repair->shop->name, $link),
            'enabled' => (bool) config('services.sms_delivery_enabled'),
            'eligible' => $repair->sms_opt_in && filled($repair->sms_recipient_phone),
            'state' => $message?->state->value,
            'reason' => $message?->suppression_reason,
            'error' => $message?->last_error_message,
        ];
    }

    public function request(Repair $repair, string $quoteId, User $actor, bool $confirmed): void
    {
        $finance = app(RepairFinance::class);
        $latest = $finance->quotes($repair)->orderByDesc('revision')->first();
        $tracking = $finance->tracking($repair);
        $link = $tracking ? $finance->link($repair, $tracking) : null;

        if ($repair->status_key === 'collected' || $latest?->id !== $quoteId || $latest->state !== 'pending' || ! $link || $latest->tracking_id !== $tracking->id) {
            throw ValidationException::withMessages(['quote_id' => 'Publish a current quote with an active customer link first.']);
        }

        $reason = match (true) {
            ! config('services.sms_delivery_enabled') => 'delivery_disabled',
            ! $repair->sms_opt_in || blank($repair->sms_recipient_phone) => 'quote_sms_no_consent_or_number',
            default => null,
        };

        if (! $reason && ! $confirmed) {
            throw ValidationException::withMessages(['send_confirmed' => 'Confirm the customer agreed to receive this quote by SMS.']);
        }

        $message = SmsOutboxMessage::query()->firstOrCreate([
            'shop_id' => $repair->shop_id,
            'repair_id' => $repair->id,
            'event_key' => self::TYPE.':'.$quoteId,
        ], [
            'branch_id' => $repair->branch_id,
            'event_type' => self::TYPE,
            'state' => $reason ? SmsDeliveryState::Suppressed : SmsDeliveryState::Pending,
            'next_attempt_at' => $reason ? null : now(),
            'suppressed_at' => $reason ? now() : null,
            'suppression_reason' => $reason,
            'recipient' => $reason ? null : $repair->sms_recipient_phone,
            'payload' => [
                'template_key' => self::TYPE,
                'shop_name' => $repair->shop->name,
                'tracking_url' => $link,
                'quote_id' => $quoteId,
            ],
        ]);

        $requeued = ! $reason && (
            $message->state === SmsDeliveryState::Failed
            || ($message->state === SmsDeliveryState::Suppressed
                && in_array($message->suppression_reason, ['delivery_disabled', 'quote_sms_no_consent_or_number'], true))
        );
        if ($requeued) {
            $message->update([
                'state' => SmsDeliveryState::Pending,
                'attempts' => 0,
                'recipient' => $repair->sms_recipient_phone,
                'next_attempt_at' => now(),
                'failed_at' => null,
                'last_error_code' => null,
                'last_error_message' => null,
                'suppressed_at' => null,
                'suppression_reason' => null,
            ]);
        }

        if ($message->wasRecentlyCreated || $requeued) {
            app(AuditLogger::class)->record('quote.sms_requested', $repair->shop, $repair->branch, $actor, 'repair_finance', $quoteId);
            if (! $reason) {
                ProcessSmsOutboxMessage::dispatch($repair->shop_id, $message->id)->afterCommit();
            }
        }
    }

    public function isCurrent(Repair $repair, SmsOutboxMessage $message): bool
    {
        $finance = app(RepairFinance::class);
        $latest = $finance->quotes($repair)->orderByDesc('revision')->first();

        return $repair->status_key !== 'collected' && $latest && $latest->state === 'pending'
            && $latest->id === ($message->payload['quote_id'] ?? null)
            && $latest->tracking_id === $finance->tracking($repair)?->id;
    }
}
