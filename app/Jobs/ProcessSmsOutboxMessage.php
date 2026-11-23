<?php

namespace App\Jobs;

use App\Sms\SmsDeliveryService;
use App\Sms\SmsEligibility;
use App\Sms\SmsMessage;
use App\Sms\SmsProvider;
use App\Sms\SmsSendResult;
use App\Sms\SmsTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Claim, send outside the lock, then record the provider result under a fresh
 * short tenant transaction. Duplicate jobs are safe because the claim is
 * exclusive; a stale owner cannot overwrite a reclaimed lease.
 */
final class ProcessSmsOutboxMessage implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(
        public readonly string $shopId,
        public readonly string $messageId,
    ) {}

    public function handle(
        SmsDeliveryService $delivery,
        SmsEligibility $eligibility,
        SmsProvider $provider,
        SmsTemplates $templates,
    ): void {
        // Recovery pause preserves the intent and attempts; never mark it suppressed.
        if (! config('services.sms_delivery_enabled', true)) {
            return;
        }

        $ownerId = (string) Str::uuid7();
        $message = $delivery->claim($this->shopId, $this->messageId, $ownerId);

        if (! $message) {
            return;
        }

        $suppressionReason = $eligibility->suppressionReason($message);

        if ($suppressionReason !== null) {
            $delivery->suppress($message, $ownerId, $suppressionReason);

            return;
        }

        $payload = $message->payload;

        if (! is_array($payload)
            || ! is_string($payload['template_key'] ?? null)
            || ! is_string($payload['shop_name'] ?? null)
            || ! is_string($payload['tracking_url'] ?? null)
            || ! is_string($message->recipient)
            || $message->recipient === '') {
            $delivery->record($message, $ownerId, SmsSendResult::failed(
                'invalid_outbox_payload',
                'The queued SMS message is incomplete.',
            ));

            return;
        }

        try {
            $body = $templates->render(
                $payload['template_key'],
                $payload['shop_name'],
                $payload['tracking_url'],
                is_string($payload['status_label'] ?? null) ? $payload['status_label'] : null,
            );
            $sms = new SmsMessage(
                recipient: $message->recipient,
                body: $body,
                senderId: SmsMessage::formatSenderId($payload['shop_name']),
            );
        } catch (InvalidArgumentException) {
            $delivery->record($message, $ownerId, SmsSendResult::failed(
                'invalid_message',
                'The queued SMS message could not be rendered.',
            ));

            return;
        }

        try {
            $result = $provider->send($sms);
        } catch (Throwable) {
            $delivery->record($message, $ownerId, SmsSendResult::ambiguous(
                'send_exception',
                'The SMS provider call did not complete.',
            ));

            return;
        }

        $delivery->record($message, $ownerId, $result);
    }
}
