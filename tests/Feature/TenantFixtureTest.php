<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\RepairStatus;
use App\Models\ShopSettings;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class TenantFixtureTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fixture_set_creates_the_full_alpha_beta_matrix(): void
    {
        $fixtures = TenantFixtures::create();

        $this->assertSame('alpha-repairs', $fixtures->shop('alpha')->slug);
        $this->assertSame('beta-repairs', $fixtures->shop('beta')->slug);
        $this->assertSame('Alpha Main', $fixtures->branch('alpha_main')->name);
        $this->assertSame('Alpha Annex', $fixtures->branch('alpha_annex')->name);
        $this->assertTrue($fixtures->branch('alpha_main')->active);
        $this->assertFalse($fixtures->branch('alpha_inactive')->active);
        $this->assertSame('Beta Main', $fixtures->branch('beta_main')->name);
        $this->assertSame(8, count($fixtures->users));
        $this->assertSame(8, count($fixtures->memberships));
        $this->assertSame(6, count($fixtures->grants));
        $this->assertFalse($fixtures->membership('alpha_disabled_desk')->enabled);
        $this->assertFalse($fixtures->grant('alpha_disabled_grant')->enabled);
        $this->assertTrue($fixtures->grant('alpha_inactive_branch')->enabled);
        $this->assertTrue($fixtures->user('platform_admin')->is_platform_admin);
        $this->assertNotNull($fixtures->password);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame('#0F766E', ShopSettings::query()->sole()->brand_color);
            $this->assertTrue(ShopSettings::query()->sole()->collection_sms_enabled);
            $this->assertSame(8, RepairStatus::query()->count());
        });

        app(TenantContext::class)->run($fixtures->shop('beta')->id, function (): void {
            $this->assertSame('#B45309', ShopSettings::query()->sole()->brand_color);
            $this->assertFalse(ShopSettings::query()->sole()->collection_sms_enabled);
            $this->assertSame(8, RepairStatus::query()->count());
        });
    }

    public function test_fixture_branches_are_visible_only_through_tenant_context(): void
    {
        $fixtures = TenantFixtures::create();

        $this->assertSame(0, DB::table('branches')->count());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(3, DB::table('branches')->count());
            $this->assertSame(3, Branch::query()->count());
        });

        app(TenantContext::class)->run($fixtures->shop('beta')->id, function (): void {
            $this->assertSame(1, DB::table('branches')->count());
        });
    }

    public function test_fixture_access_matrix_matches_the_documented_roles(): void
    {
        $fixtures = TenantFixtures::create();
        $resolver = app(ShopAccessResolver::class);

        $alphaOwner = $resolver->resolve($fixtures->user('alpha_owner'), 'alpha-repairs');
        $this->assertNotNull($alphaOwner);
        $this->assertTrue($alphaOwner->isOwner());
        $this->assertSame(
            collect([$fixtures->branch('alpha_main')->id, $fixtures->branch('alpha_annex')->id])
                ->sort()
                ->values()
                ->all(),
            $alphaOwner->branches->pluck('id')->sort()->values()->all(),
        );

        $mainDesk = $resolver->resolve($fixtures->user('alpha_main_desk'), 'alpha-repairs');
        $this->assertNotNull($mainDesk);
        $this->assertTrue($mainDesk->isFrontDesk());
        $this->assertSame([$fixtures->branch('alpha_main')->id], $mainDesk->branchIds()->all());
        $this->assertNull($resolver->resolve($fixtures->user('alpha_main_desk'), 'beta-repairs'));

        $multiShopAlpha = $resolver->resolve($fixtures->user('multi_shop_desk'), 'alpha-repairs');
        $multiShopBeta = $resolver->resolve($fixtures->user('multi_shop_desk'), 'beta-repairs');
        $this->assertNotNull($multiShopAlpha);
        $this->assertNotNull($multiShopBeta);
        $this->assertSame([$fixtures->branch('alpha_main')->id], $multiShopAlpha->branchIds()->all());
        $this->assertSame([$fixtures->branch('beta_main')->id], $multiShopBeta->branchIds()->all());

        $this->assertNull($resolver->resolve($fixtures->user('alpha_disabled_desk'), 'alpha-repairs'));
        $this->assertNull($resolver->resolve($fixtures->user('alpha_disabled_grant_desk'), 'alpha-repairs'));
        $this->assertNull($resolver->resolve($fixtures->user('alpha_inactive_branch_desk'), 'alpha-repairs'));
        $this->assertNull($resolver->resolve($fixtures->user('platform_admin'), 'alpha-repairs'));
    }

    public function test_fixture_users_can_sign_in_and_disabled_memberships_have_no_shop_access(): void
    {
        $fixtures = TenantFixtures::create();

        $this->post('/login', [
            'email' => $fixtures->user('alpha_owner')->email,
            'password' => $fixtures->password,
        ])->assertRedirect('/account');
        $this->assertAuthenticatedAs($fixtures->user('alpha_owner'));

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $fixtures->user('multi_shop_desk')->email,
            'password' => $fixtures->password,
        ])->assertRedirect('/account');
        $this->assertAuthenticatedAs($fixtures->user('multi_shop_desk'));

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $fixtures->user('alpha_disabled_desk')->email,
            'password' => $fixtures->password,
        ])->assertRedirect('/account');
        $this->assertAuthenticatedAs($fixtures->user('alpha_disabled_desk'));
        $this->assertFalse(Gate::forUser($fixtures->user('alpha_disabled_desk'))
            ->allows('view', $fixtures->shop('alpha')));
    }

    public function test_authenticated_fixture_user_is_subject_to_the_same_shop_scope(): void
    {
        $fixtures = TenantFixtures::create();
        $desk = $fixtures->user('alpha_main_desk');

        $this->post('/login', [
            'email' => $desk->email,
            'password' => $fixtures->password,
        ])->assertRedirect('/account');

        $this->assertAuthenticatedAs($desk);

        $gate = Gate::forUser(auth()->user());

        $this->assertTrue($gate->allows('view', $fixtures->shop('alpha')));
        $this->assertTrue($gate->allows('operate', $fixtures->branch('alpha_main')));
        $this->assertFalse($gate->allows('operate', $fixtures->branch('alpha_annex')));
        $this->assertFalse($gate->allows('view', $fixtures->shop('beta')));
    }

    public function test_fixture_policies_do_not_grant_platform_admin_or_disabled_access(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $alphaMain = $fixtures->branch('alpha_main');
        $alphaAnnex = $fixtures->branch('alpha_annex');
        $beta = $fixtures->shop('beta');
        $betaMain = $fixtures->branch('beta_main');

        $alphaOwner = Gate::forUser($fixtures->user('alpha_owner'));
        $this->assertTrue($alphaOwner->allows('view', $alpha));
        $this->assertTrue($alphaOwner->allows('manage', $alpha));
        $this->assertTrue($alphaOwner->allows('operate', $alphaMain));
        $this->assertTrue($alphaOwner->allows('operate', $alphaAnnex));
        $this->assertFalse($alphaOwner->allows('operate', $betaMain));

        $mainDesk = Gate::forUser($fixtures->user('alpha_main_desk'));
        $this->assertTrue($mainDesk->allows('view', $alpha));
        $this->assertFalse($mainDesk->allows('manage', $alpha));
        $this->assertTrue($mainDesk->allows('operate', $alphaMain));
        $this->assertFalse($mainDesk->allows('operate', $alphaAnnex));
        $this->assertFalse($mainDesk->allows('view', $beta));
        $this->assertFalse($mainDesk->allows('operate', $betaMain));

        $platformAdmin = Gate::forUser($fixtures->user('platform_admin'));
        $this->assertFalse($platformAdmin->allows('view', $alpha));
        $this->assertFalse($platformAdmin->allows('manage', $alpha));
        $this->assertFalse($platformAdmin->allows('operate', $alphaMain));

        $disabled = Gate::forUser($fixtures->user('alpha_disabled_desk'));
        $this->assertFalse($disabled->allows('view', $alpha));
        $this->assertFalse($disabled->allows('operate', $alphaMain));
    }
}
