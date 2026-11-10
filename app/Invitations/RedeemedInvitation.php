<?php

namespace App\Invitations;

use App\Models\Shop;
use App\Models\ShopInvitation;
use App\Models\ShopMembership;
use App\Models\User;

final class RedeemedInvitation
{
    public function __construct(
        public readonly Shop $shop,
        public readonly User $user,
        public readonly ShopMembership $membership,
        public readonly ShopInvitation $invitation,
        public readonly bool $createdUser,
    ) {}
}
