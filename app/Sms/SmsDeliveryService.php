<?php

namespace App\Sms;

use App\Enums\SmsDeliveryState;
use App\Models\Shop;
use App\Models\SmsOutboxMessage;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Short, tenant-scoped claim/lease transactions for the SMS worker. Provider
 * I/O must happen outside these methods.
 */
final class SmsDeliveryService
{
    public const LEASE_SECONDS = 60;

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SmsRetryPolicy $retryPolicy,
    ) {}

    public function claim(
        string $shopId,
        string $messageId,
        string $ownerId,
        int $leaseSeconds = self::LEASE_SECONDS,
    ): ?SmsOutboxMessage {
        $this->assertIds($shopId, $messageId, $ownerId);

        return DB::transaction(function () use ($shopId, $messageId, $ownerId, $leaseSeconds): ?SmsOutboxMessage {
            return $this->tenantContext->run($shopId, function () use ($shopId, $messageId, $ownerId, $leaseSeconds): ?SmsOutboxMessage {
                $message = SmsOutboxMessage::query()
                    ->where('shop_id', $shopId)
                    ->whereKey($messageId)
                    ->lockForUpdate()
                    ->first();

                if (! $message) {
                    return null;
                }

                $now = now();
                $leaseActive = $message->state === SmsDeliveryState::Sending
                    && $message->send_lease_expires_at !== null
                    && $message->send_lease_expires_at->isFuture();

                if ($leaseActive) {
                    return null;
                }

                if ($message->state === SmsDeliveryState::Sending) {
                    $message->state = SmsDeliveryState::Ambiguous;
                    $message->send_lease_owner = null;
                    $message->send_lease_expires_at = null;
                    $message->next_attempt_at = null;
                    $message->failed_at = null;
                    $message->last_error_code = 'lease_expired';
                    $message->last_error_message = 'The send lease expired before an outcome was recorded.';
                    $message->save();

                    return null;
                }

                $due = in_array($message->state, [SmsDeliveryState::Pending, SmsDeliveryState::RetryWait], true)
                    && ($message->next_attempt_at === null || $message->next_attempt_at->lessThanOrEqualTo($now));

                if (! $due) {
                    return null;
                }

                if (! Shop::query()->whereKey($shopId)->where('enabled', true)->exists()) {
                    $message->state = SmsDeliveryState::Suppressed;
                    $message->suppressed_at = now();
                    $message->suppression_reason = SmsEligibility::SUPPRESS_SHOP_SUSPENDED;
                    $message->next_attempt_at = null;
                    $message->send_lease_owner = null;
                    $message->send_lease_expires_at = null;
                    $message->last_error_code = null;
                    $message->last_error_message = null;
                    $message->save();

                    return null;
                }

                $message->state = SmsDeliveryState::Sending;
                $message->attempts++;
                $message->send_lease_owner = $ownerId;
                $message->send_lease_expires_at = $now->copy()->addSeconds($leaseSeconds);
                $message->save();

                return $message->refresh();
            });
        });
    }

    public function record(SmsOutboxMessage $message, string $ownerId, SmsSendResult $result): bool
    {
        $this->assertIds($message->shop_id, $message->id, $ownerId);

        return DB::transaction(function () use ($message, $ownerId, $result): bool {
            return $this->tenantContext->run($message->shop_id, function () use ($message, $ownerId, $result): bool {
                $locked = SmsOutboxMessage::query()
                    ->where('shop_id', $message->shop_id)
                    ->whereKey($message->id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked
                    || $locked->state !== SmsDeliveryState::Sending
                    || $locked->send_lease_owner !== $ownerId) {
                    return false;
                }

                $locked->send_lease_owner = null;
                $locked->send_lease_expires_at = null;
                $locked->next_attempt_at = null;

                match ($result->outcome) {
                    SmsSendOutcome::Accepted => $this->recordAccepted($locked, $result),
                    SmsSendOutcome::Failed => $this->recordFailed($locked, $result),
                    SmsSendOutcome::Ambiguous => $this->recordAmbiguous($locked, $result),
                };

                $locked->save();

                return true;
            });
        });
    }

    public function suppress(SmsOutboxMessage $message, string $ownerId, string $reason): bool
    {
        $this->assertIds($message->shop_id, $message->id, $ownerId);

        return DB::transaction(function () use ($message, $ownerId, $reason): bool {
            return $this->tenantContext->run($message->shop_id, function () use ($message, $ownerId, $reason): bool {
                $locked = SmsOutboxMessage::query()
                    ->where('shop_id', $message->shop_id)
                    ->whereKey($message->id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked
                    || $locked->state !== SmsDeliveryState::Sending
                    || $locked->send_lease_owner !== $ownerId) {
                    return false;
                }

                $locked->state = SmsDeliveryState::Suppressed;
                $locked->suppressed_at = now();
                $locked->suppression_reason = $reason;
                $locked->next_attempt_at = null;
                $locked->send_lease_owner = null;
                $locked->send_lease_expires_at = null;
                $locked->last_error_code = null;
                $locked->last_error_message = null;
                $locked->save();

                return true;
            });
        });
    }

    private function recordAccepted(SmsOutboxMessage $message, SmsSendResult $result): void
    {
        $message->state = SmsDeliveryState::Accepted;
        $message->provider_message_id = $result->providerMessageId;
        $message->accepted_at = now();
        $message->failed_at = null;
        $message->last_error_code = null;
        $message->last_error_message = null;
    }

    private function recordFailed(SmsOutboxMessage $message, SmsSendResult $result): void
    {
        if ($this->retryPolicy->shouldRetry($result, $message->attempts)) {
            $message->state = SmsDeliveryState::RetryWait;
            $message->next_attempt_at = now()->addSeconds(
                $this->retryPolicy->delaySeconds($message->attempts, $result->retryAfterSeconds),
            );
            $message->failed_at = null;
        } else {
            $message->state = SmsDeliveryState::Failed;
            $message->next_attempt_at = null;
            $message->failed_at = now();
        }

        $message->last_error_code = $result->errorCode;
        $message->last_error_message = $result->errorMessage;
    }

    private function recordAmbiguous(SmsOutboxMessage $message, SmsSendResult $result): void
    {
        $message->state = SmsDeliveryState::Ambiguous;
        $message->next_attempt_at = null;
        $message->failed_at = null;
        $message->last_error_code = $result->errorCode;
        $message->last_error_message = $result->errorMessage;
    }

    private function assertIds(string $shopId, string $messageId, string $ownerId): void
    {
        foreach ([$shopId, $messageId, $ownerId] as $value) {
            if (! Str::isUuid($value)) {
                throw new InvalidArgumentException('SMS dispatch identifiers must be UUIDs.');
            }
        }
    }
}
