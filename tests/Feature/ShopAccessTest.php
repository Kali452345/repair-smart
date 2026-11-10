<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ShopAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_sees_all_active_branches_and_can_manage_the_shop(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs', 'name' => 'Alpha Repairs']);
        $main = $this->createBranch($alpha, 'Alpha Main');
        $annex = $this->createBranch($alpha, 'Alpha Annex');
        $inactive = $this->createBranch($alpha, 'Alpha Closed', false);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $betaMain = $this->createBranch($beta, 'Beta Main');
        $owner = User::factory()->create();
        $this->createMembership($alpha, $owner, MembershipRole::Owner);

        $resolver = app(ShopAccessResolver::class);
        $access = $resolver->resolve($owner, 'alpha-repairs');

        $this->assertNotNull($access);
        $this->assertTrue($access->shop->is($alpha));
        $this->assertTrue($access->isOwner());
        $this->assertFalse($access->isFrontDesk());
        $this->assertCount(2, $access->branches);
        $this->assertTrue($access->canAccessBranch($main));
        $this->assertTrue($access->canAccessBranch($annex));
        $this->assertFalse($access->canAccessBranch($inactive));
        $this->assertFalse($access->canAccessBranch($betaMain));

        $gate = Gate::forUser($owner);

        $this->assertTrue($gate->allows('view', $alpha));
        $this->assertTrue($gate->allows('manage', $alpha));
        $this->assertTrue($gate->allows('view', $main));
        $this->assertTrue($gate->allows('operate', $main));
        $this->assertTrue($gate->allows('manage', $main));
        $this->assertTrue($gate->allows('operate', $annex));
        $this->assertFalse($gate->allows('operate', $betaMain));
        $this->assertFalse($gate->allows('manage', $beta));
    }

    public function test_main_only_front_desk_is_denied_annex_and_beta(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $main = $this->createBranch($alpha, 'Alpha Main');
        $annex = $this->createBranch($alpha, 'Alpha Annex');
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $betaMain = $this->createBranch($beta, 'Beta Main');
        $desk = User::factory()->create();
        $membership = $this->createMembership($alpha, $desk, MembershipRole::FrontDesk);
        $this->grantBranch($alpha, $membership, $main);

        $access = app(ShopAccessResolver::class)->resolve($desk, 'alpha-repairs');

        $this->assertNotNull($access);
        $this->assertFalse($access->isOwner());
        $this->assertTrue($access->isFrontDesk());
        $this->assertSame([$main->id], $access->branchIds()->all());
        $this->assertTrue($access->canAccessBranch($main));
        $this->assertFalse($access->canAccessBranch($annex));

        $gate = Gate::forUser($desk);

        $this->assertTrue($gate->allows('view', $alpha));
        $this->assertFalse($gate->allows('manage', $alpha));
        $this->assertTrue($gate->allows('view', $main));
        $this->assertTrue($gate->allows('operate', $main));
        $this->assertFalse($gate->allows('manage', $main));
        $this->assertFalse($gate->allows('view', $annex));
        $this->assertFalse($gate->allows('operate', $annex));
        $this->assertNull(app(ShopAccessResolver::class)->resolve($desk, 'beta-repairs'));
        $this->assertFalse($gate->allows('view', $beta));
        $this->assertFalse($gate->allows('operate', $betaMain));
    }

    public function test_platform_admin_without_membership_has_no_shop_or_repair_access(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $main = $this->createBranch($alpha, 'Alpha Main');
        $admin = User::factory()->create(['is_platform_admin' => true]);

        $this->assertTrue($admin->is_platform_admin);

        $this->assertNull(app(ShopAccessResolver::class)->resolve($admin, 'alpha-repairs'));

        $gate = Gate::forUser($admin);

        $this->assertFalse($gate->allows('view', $alpha));
        $this->assertFalse($gate->allows('manage', $alpha));
        $this->assertFalse($gate->allows('view', $main));
        $this->assertFalse($gate->allows('operate', $main));
    }

    public function test_disabled_membership_user_and_shop_are_denied(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $resolver = app(ShopAccessResolver::class);

        $disabledMember = User::factory()->create();
        $this->createMembership($alpha, $disabledMember, MembershipRole::Owner, false);
        $this->assertNull($resolver->resolve($disabledMember, 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($disabledMember)->allows('view', $alpha));

        $disabledUser = User::factory()->create(['enabled' => false]);
        $this->createMembership($alpha, $disabledUser, MembershipRole::Owner);
        $this->assertNull($resolver->resolve($disabledUser, 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($disabledUser)->allows('view', $alpha));

        $disabledShop = Shop::factory()->create(['slug' => 'closed-shop', 'enabled' => false]);
        $disabledShopUser = User::factory()->create();
        $this->createMembership($disabledShop, $disabledShopUser, MembershipRole::Owner);
        $this->assertNull($resolver->resolve($disabledShopUser, 'closed-shop'));
        $this->assertFalse(Gate::forUser($disabledShopUser)->allows('view', $disabledShop));
    }

    public function test_disabled_grant_and_inactive_granted_branch_are_denied(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $main = $this->createBranch($alpha, 'Alpha Main');
        $inactive = $this->createBranch($alpha, 'Alpha Closed', false);
        $desk = User::factory()->create();
        $membership = $this->createMembership($alpha, $desk, MembershipRole::FrontDesk);

        $this->grantBranch($alpha, $membership, $main, false);
        $this->grantBranch($alpha, $membership, $inactive);

        $this->assertNull(app(ShopAccessResolver::class)->resolve($desk, 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($desk)->allows('view', $alpha));
        $this->assertFalse(Gate::forUser($desk)->allows('view', $main));
        $this->assertFalse(Gate::forUser($desk)->allows('operate', $inactive));
    }

    public function test_unknown_shop_slug_is_denied(): void
    {
        $owner = User::factory()->create();

        $this->assertNull(app(ShopAccessResolver::class)->resolve($owner, 'missing-shop'));
    }

    private function createBranch(Shop $shop, string $name, bool $active = true): Branch
    {
        return app(TenantContext::class)->run(
            $shop->id,
            fn () => Branch::factory()->create([
                'shop_id' => $shop->id,
                'name' => $name,
                'active' => $active,
            ]),
        );
    }

    private function createMembership(
        Shop $shop,
        User $user,
        MembershipRole $role,
        bool $enabled = true,
    ): ShopMembership {
        return ShopMembership::factory()->create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'role' => $role,
            'enabled' => $enabled,
        ]);
    }

    private function grantBranch(
        Shop $shop,
        ShopMembership $membership,
        Branch $branch,
        bool $enabled = true,
    ): MembershipBranchGrant {
        return MembershipBranchGrant::create([
            'shop_id' => $shop->id,
            'membership_id' => $membership->id,
            'branch_id' => $branch->id,
            'enabled' => $enabled,
        ]);
    }
}
