<?php

namespace Tests\Feature;

use App\Tenancy\ShopAccessResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class ShopAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_sees_all_active_branches_and_can_manage_the_shop(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $alphaOwner = $fixtures->user('alpha_owner');

        $access = app(ShopAccessResolver::class)->resolve($alphaOwner, 'alpha-repairs');

        $this->assertNotNull($access);
        $this->assertTrue($access->shop->is($alpha));
        $this->assertTrue($access->isOwner());
        $this->assertFalse($access->isFrontDesk());
        $this->assertCount(2, $access->branches);
        $this->assertTrue($access->canAccessBranch($fixtures->branch('alpha_main')));
        $this->assertTrue($access->canAccessBranch($fixtures->branch('alpha_annex')));
        $this->assertFalse($access->canAccessBranch($fixtures->branch('alpha_inactive')));
        $this->assertFalse($access->canAccessBranch($fixtures->branch('beta_main')));

        $gate = Gate::forUser($alphaOwner);

        $this->assertTrue($gate->allows('view', $alpha));
        $this->assertTrue($gate->allows('manage', $alpha));
        $this->assertTrue($gate->allows('view', $fixtures->branch('alpha_main')));
        $this->assertTrue($gate->allows('operate', $fixtures->branch('alpha_main')));
        $this->assertTrue($gate->allows('manage', $fixtures->branch('alpha_main')));
        $this->assertTrue($gate->allows('operate', $fixtures->branch('alpha_annex')));
        $this->assertFalse($gate->allows('operate', $fixtures->branch('beta_main')));
        $this->assertFalse($gate->allows('manage', $fixtures->shop('beta')));
    }

    public function test_main_only_front_desk_is_denied_annex_and_beta(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');
        $desk = $fixtures->user('alpha_main_desk');

        $access = app(ShopAccessResolver::class)->resolve($desk, 'alpha-repairs');

        $this->assertNotNull($access);
        $this->assertFalse($access->isOwner());
        $this->assertTrue($access->isFrontDesk());
        $this->assertSame([$fixtures->branch('alpha_main')->id], $access->branchIds()->all());
        $this->assertTrue($access->canAccessBranch($fixtures->branch('alpha_main')));
        $this->assertFalse($access->canAccessBranch($fixtures->branch('alpha_annex')));

        $gate = Gate::forUser($desk);

        $this->assertTrue($gate->allows('view', $alpha));
        $this->assertFalse($gate->allows('manage', $alpha));
        $this->assertTrue($gate->allows('view', $fixtures->branch('alpha_main')));
        $this->assertTrue($gate->allows('operate', $fixtures->branch('alpha_main')));
        $this->assertFalse($gate->allows('manage', $fixtures->branch('alpha_main')));
        $this->assertFalse($gate->allows('view', $fixtures->branch('alpha_annex')));
        $this->assertFalse($gate->allows('operate', $fixtures->branch('alpha_annex')));
        $this->assertNull(app(ShopAccessResolver::class)->resolve($desk, 'beta-repairs'));
        $this->assertFalse($gate->allows('view', $beta));
        $this->assertFalse($gate->allows('operate', $fixtures->branch('beta_main')));
    }

    public function test_multi_shop_user_switches_shops_explicitly(): void
    {
        $fixtures = TenantFixtures::create();
        $resolver = app(ShopAccessResolver::class);
        $desk = $fixtures->user('multi_shop_desk');

        $alpha = $resolver->resolve($desk, 'alpha-repairs');
        $beta = $resolver->resolve($desk, 'beta-repairs');

        $this->assertNotNull($alpha);
        $this->assertNotNull($beta);
        $this->assertSame([$fixtures->branch('alpha_main')->id], $alpha->branchIds()->all());
        $this->assertSame([$fixtures->branch('beta_main')->id], $beta->branchIds()->all());
        $this->assertFalse($alpha->canAccessBranch($fixtures->branch('beta_main')));
        $this->assertFalse($beta->canAccessBranch($fixtures->branch('alpha_main')));
    }

    public function test_platform_admin_without_membership_has_no_shop_or_repair_access(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $admin = $fixtures->user('platform_admin');

        $this->assertTrue($admin->is_platform_admin);
        $this->assertNull(app(ShopAccessResolver::class)->resolve($admin, 'alpha-repairs'));

        $gate = Gate::forUser($admin);

        $this->assertFalse($gate->allows('view', $alpha));
        $this->assertFalse($gate->allows('manage', $alpha));
        $this->assertFalse($gate->allows('view', $fixtures->branch('alpha_main')));
        $this->assertFalse($gate->allows('operate', $fixtures->branch('alpha_main')));
    }

    public function test_disabled_membership_grant_and_inactive_branch_are_denied(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $resolver = app(ShopAccessResolver::class);

        $this->assertNull($resolver->resolve($fixtures->user('alpha_disabled_desk'), 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($fixtures->user('alpha_disabled_desk'))->allows('view', $alpha));

        $this->assertNull($resolver->resolve($fixtures->user('alpha_disabled_grant_desk'), 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($fixtures->user('alpha_disabled_grant_desk'))->allows('view', $alpha));

        $this->assertNull($resolver->resolve($fixtures->user('alpha_inactive_branch_desk'), 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($fixtures->user('alpha_inactive_branch_desk'))->allows('view', $alpha));
    }

    public function test_unknown_shop_slug_is_denied(): void
    {
        $fixtures = TenantFixtures::create();

        $this->assertNull(app(ShopAccessResolver::class)->resolve($fixtures->user('alpha_owner'), 'missing-shop'));
    }
}
