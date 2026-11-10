<?php

namespace App\Invitations;

final class InvitationTokens
{
    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function digest(string $token): string
    {
        return hash('sha256', $token);
    }
}
