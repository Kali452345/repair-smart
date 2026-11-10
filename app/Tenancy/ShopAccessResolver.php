<?php

namespace App\Tenancy;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use Illuminate\Support\Collection;

final class ShopAccessResolver
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function resolve(User $user, string $shopSlug): ?ShopAccess
    {
        if (! $user->enabled) {
            return null;
        }

        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        return $shop ? $this->forShop($user, $shop) : null;
    }

    public function forShop(User $user, Shop $shop): ?ShopAccess
    {
        if (! $user->enabled || ! $shop->enabled) {
            return null;
        }

        $membership = ShopMembership::query()
            ->where('shop_id', $shop->id)
            ->where('user_id', $user->id)
            ->where('enabled', true)
            ->first();

        if (! $membership) {
            return null;
        }

        $branches = $this->tenantContext->run($shop->id, function () use ($membership): Collection {
            $query = Branch::query()
                ->where('active', true)
                ->orderBy('name');

            if ($membership->role === MembershipRole::FrontDesk) {
                $branchIds = MembershipBranchGrant::query()
                    ->where('membership_id', $membership->id)
                    ->where('enabled', true)
                    ->pluck('branch_id');

                $query->whereIn('id', $branchIds->all());
            }

            return $query->get();
        });

        if ($membership->role === MembershipRole::FrontDesk && $branches->isEmpty()) {
            return null;
        }

        return new ShopAccess($shop, $membership, $branches);
    }
}
