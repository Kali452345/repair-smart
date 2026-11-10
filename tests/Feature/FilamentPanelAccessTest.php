<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_platform_admin_can_open_platform_panel_and_settings(): void
    {
        $fixtures = TenantFixtures::create();
        $admin = $fixtures->user('platform_admin');

        $this->actingAs($admin)
            ->get('/platform')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/platform/settings')
            ->assertOk()
            ->assertSee('Platform settings');

        $this->actingAs($admin)
            ->get('/account')
            ->assertOk()
            ->assertSee('Open platform settings');
    }

    public function test_shop_owner_can_open_only_their_authorized_shop_panel(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs')
            ->assertOk();

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/settings')
            ->assertOk()
            ->assertSee('Shop settings');

        $this->actingAs($owner)
            ->get('/shop/beta-repairs')
            ->assertNotFound();

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/admin')
            ->assertRedirect(route('filament.shop.pages.dashboard', ['tenant' => 'alpha-repairs']));

        $this->actingAs($owner)
            ->get('/account')
            ->assertOk()
            ->assertSee('Alpha Repairs')
            ->assertDontSee('Beta Repairs')
            ->assertDontSee('Open platform settings');

        $this->actingAs($owner)
            ->get('/shop')
            ->assertRedirect('/shop/alpha-repairs');
    }

    public function test_beta_owner_is_scoped_to_the_beta_shop_panel(): void
    {
        $fixtures = TenantFixtures::create();
        $betaOwner = $fixtures->user('beta_owner');

        $this->actingAs($betaOwner)
            ->get('/shop/beta-repairs')
            ->assertOk();

        $this->actingAs($betaOwner)
            ->get('/shop/alpha-repairs')
            ->assertNotFound();
    }

    public function test_owner_cannot_open_the_platform_panel(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'))
            ->get('/platform')
            ->assertForbidden();

        $this->actingAs($fixtures->user('beta_owner'))
            ->get('/platform/settings')
            ->assertForbidden();
    }

    public function test_platform_admin_without_membership_cannot_open_a_shop_panel(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('platform_admin'))
            ->get('/shop/alpha-repairs')
            ->assertForbidden();
    }

    public function test_front_desk_cannot_open_shop_or_platform_administration(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->get('/shop/alpha-repairs')
            ->assertForbidden();

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->get('/platform')
            ->assertForbidden();

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->get('/account')
            ->assertOk()
            ->assertSee('No shop administration access is assigned to this account.');
    }

    public function test_guests_are_redirected_to_the_shared_login(): void
    {
        $fixtures = TenantFixtures::create();

        $this->get('/platform')
            ->assertRedirect('/login');

        $this->get('/shop/'.$fixtures->shop('alpha')->slug)
            ->assertRedirect('/login');
    }
}
