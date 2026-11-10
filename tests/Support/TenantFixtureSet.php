<?php

namespace Tests\Support;

use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use InvalidArgumentException;

/**
 * Named fixtures for the Alpha/Beta tenant scenarios in docs/fixtures.md.
 *
 * Keys:
 * - shops: alpha, beta
 * - branches: alpha_main, alpha_annex, alpha_inactive, beta_main
 * - users: platform_admin, alpha_owner, beta_owner, alpha_main_desk,
 *   multi_shop_desk, alpha_disabled_desk, alpha_disabled_grant_desk,
 *   alpha_inactive_branch_desk
 * - memberships and grants use the matching names where applicable.
 */
final class TenantFixtureSet
{
    /**
     * @param  array<string, Shop>  $shops
     * @param  array<string, Branch>  $branches
     * @param  array<string, User>  $users
     * @param  array<string, ShopMembership>  $memberships
     * @param  array<string, MembershipBranchGrant>  $grants
     */
    public function __construct(
        public readonly string $password,
        public readonly array $shops,
        public readonly array $branches,
        public readonly array $users,
        public readonly array $memberships,
        public readonly array $grants,
    ) {}

    public function shop(string $key): Shop
    {
        return $this->shops[$key] ?? throw new InvalidArgumentException("Unknown shop fixture [{$key}].");
    }

    public function branch(string $key): Branch
    {
        return $this->branches[$key] ?? throw new InvalidArgumentException("Unknown branch fixture [{$key}].");
    }

    public function user(string $key): User
    {
        return $this->users[$key] ?? throw new InvalidArgumentException("Unknown user fixture [{$key}].");
    }

    public function membership(string $key): ShopMembership
    {
        return $this->memberships[$key] ?? throw new InvalidArgumentException("Unknown membership fixture [{$key}].");
    }

    public function grant(string $key): MembershipBranchGrant
    {
        return $this->grants[$key] ?? throw new InvalidArgumentException("Unknown grant fixture [{$key}].");
    }
}
