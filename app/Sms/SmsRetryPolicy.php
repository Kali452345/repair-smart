<?php

namespace App\Sms;

/**
 * Four total attempts with 1, 5, and 30 minute delays. A provider Retry-After
 * may lengthen a delay but never shorten it. Ambiguous outcomes are never
 * retried automatically.
 */
final class SmsRetryPolicy
{
    public const MAX_ATTEMPTS = 4;

    public function shouldRetry(SmsSendResult $result, int $attempts): bool
    {
        return $result->outcome === SmsSendOutcome::Failed
            && $result->retryable
            && $attempts < self::MAX_ATTEMPTS;
    }

    public function delaySeconds(int $attempts, ?int $providerRetryAfterSeconds = null): int
    {
        $base = match ($attempts) {
            1 => 60,
            2 => 300,
            3 => 1800,
            default => 0,
        };

        return max($base, $providerRetryAfterSeconds ?? 0);
    }
}
