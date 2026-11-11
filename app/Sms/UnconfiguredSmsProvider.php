<?php

namespace App\Sms;

/**
 * Fail-closed provider used until the real adapter is configured in F09-06.
 * It records a known failure rather than crashing the worker or sending via an
 * unintended transport.
 */
final class UnconfiguredSmsProvider implements SmsProvider
{
    public function send(SmsMessage $message): SmsSendResult
    {
        return SmsSendResult::failed(
            'provider_not_configured',
            'No SMS provider is configured for this environment.',
        );
    }

    public function lookupStatus(string $providerMessageId): ?SmsStatusResult
    {
        return null;
    }
}
