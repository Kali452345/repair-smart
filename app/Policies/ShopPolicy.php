<?php

namespace App\Policies;

use App\Models\Shop;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;

final class ShopPolicy
{
    public function __construct(
        private readonly ShopAccessResolver $resolver,
    ) {}

    public function view(User $user, Shop $shop): bool
    {
        return $this->resolver->forShop($user, $shop) !== null;
    }

    public function manage(User $user, Shop $shop): bool
    {
        return $this->resolver->forShop($user, $shop)?->isOwner() ?? false;
    }
}
