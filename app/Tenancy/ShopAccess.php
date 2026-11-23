<?php

namespace App\Tenancy;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopMembership;
use Illuminate\Support\Collection;

final class ShopAccess
{
    /**
     * @param  Collection<int, Branch>  $branches
     */
    public function __construct(
        public readonly Shop $shop,
        public readonly ShopMembership $membership,
        public readonly Collection $branches,
    ) {}

    public function role(): MembershipRole
    {
        return $this->membership->role;
    }

    public function isOwner(): bool
    {
        return $this->membership->role === MembershipRole::Owner;
    }

    public function isFrontDesk(): bool
    {
        return $this->membership->role === MembershipRole::FrontDesk;
    }

    public function isTechnician(): bool
    {
        return $this->membership->role === MembershipRole::Technician;
    }

    public function canCreateRepairs(): bool
    {
        return $this->membership->role->canCreateRepairs();
    }

    public function canAccessBranch(Branch|string $branch): bool
    {
        $branchId = $branch instanceof Branch ? $branch->id : $branch;

        if ($branch instanceof Branch && $branch->shop_id !== $this->shop->id) {
            return false;
        }

        return $this->branchIds()->contains($branchId);
    }

    /**
     * @return Collection<int, string>
     */
    public function branchIds(): Collection
    {
        return $this->branches->pluck('id');
    }
}
