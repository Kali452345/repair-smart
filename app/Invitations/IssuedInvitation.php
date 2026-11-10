<?php

namespace App\Invitations;

use App\Models\ShopInvitation;

final class IssuedInvitation
{
    public function __construct(
        public readonly ShopInvitation $invitation,
        public readonly string $token,
    ) {}

    public function url(): string
    {
        return route('invite.show', ['token' => $this->token]);
    }
}
