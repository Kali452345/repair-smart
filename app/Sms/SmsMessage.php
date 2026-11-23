<?php

namespace App\Sms;

use InvalidArgumentException;

/**
 * The provider contract receives an already-normalized E.164 recipient and an
 * optional sender ID derived from the shop's name (1-11 characters).
 */
final class SmsMessage
{
    public readonly string $recipient;

    public readonly string $body;

    public readonly ?string $senderId;

    public function __construct(string $recipient, string $body, ?string $senderId = null)
    {
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $recipient)) {
            throw new InvalidArgumentException('The SMS recipient must be normalized E.164.');
        }

        $body = trim($body);

        if ($body === '') {
            throw new InvalidArgumentException('The SMS body cannot be empty.');
        }

        $this->recipient = $recipient;
        $this->body = $body;
        $this->senderId = $senderId !== null ? self::formatSenderId($senderId) : null;
    }

    /**
     * Format a shop name into a valid 1-11 character GSM/BMS Sender ID.
     *
     * Examples:
     * - "ProFix Tech" (11 chars) -> "ProFix Tech" (or "ProFixTech" when $allowSpaces is false)
     * - "Beta Repairs" (12 chars) -> "BetaRepairs" (11 chars)
     * - "Alpha Repairs" (13 chars) -> "AlphaRepair" (11 chars)
     */
    public static function formatSenderId(string $shopName, bool $allowSpaces = true): ?string
    {
        $clean = (string) preg_replace('/[^A-Za-z0-9 ]+/', ' ', $shopName);
        $clean = trim((string) preg_replace('/\s+/', ' ', $clean));

        if ($clean === '' || ! preg_match('/[A-Za-z0-9]/', $clean)) {
            return null;
        }

        if ($allowSpaces && strlen($clean) <= 11) {
            return $clean;
        }

        $compact = str_replace(' ', '', $clean);

        return $compact !== '' ? substr($compact, 0, 11) : null;
    }
}
