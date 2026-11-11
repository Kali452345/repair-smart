<?php

namespace App\Sms;

/**
 * Provider transport boundary. Adapters receive normalized E.164 recipients
 * and a ready-to-send plain-text body, and must classify failures without
 * leaking provider payloads into logs.
 */
interface SmsProvider
{
    public function send(SmsMessage $message): SmsSendResult;

    /**
     * Return a trusted status when the provider supports receipt lookup.
     * Return null when lookup is unsupported or the message is unknown.
     */
    public function lookupStatus(string $providerMessageId): ?SmsStatusResult;
}
