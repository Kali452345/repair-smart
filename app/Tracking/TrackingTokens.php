<?php

namespace App\Tracking;

final class TrackingTokens
{
    public const LENGTH_BYTES = 24;

    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(self::LENGTH_BYTES)), '+/', '-_'), '=');
    }

    public static function digest(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function isValidFormat(string $token): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{32}$/', $token) === 1;
    }
}
