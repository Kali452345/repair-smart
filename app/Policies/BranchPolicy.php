<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use App\Tenancy\ShopAccess;
use App\Tenancy\ShopAccessResolver;

final class BranchPolicy
{
    public function __construct(
        private readonly ShopAccessResolver $resolver,
    ) {}

    public function view(User $user, Branch $branch): bool
    {
        return $this->accessFor($user, $branch) !== null;
    }

    public function operate(User $user, Branch $branch): bool
    {
        return $this->accessFor($user, $branch) !== null;
    }

    public function manage(User $user, Branch $branch): bool
    {
        return $this->accessFor($user, $branch)?->isOwner() ?? false;
    }

    private function accessFor(User $user, Branch $branch): ?ShopAccess
    {
        if (! $branch->active) {
            return null;
        }

        $shop = Shop::query()->find($branch->shop_id);

        if (! $shop) {
            return null;
        }

        $access = $this->resolver->forShop($user, $shop);

        return $access?->canAccessBranch($branch) ? $access : null;
    }
}
