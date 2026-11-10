<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class CounterSessionScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_main_only_front_desk_sees_only_the_granted_branch(): void
    {
        $fixtures = TenantFixtures::create();
        $desk = $fixtures->user('alpha_main_desk');

        $response = $this->actingAs($desk)
            ->getJson('/api/counter/v1/session')
            ->assertOk()
            ->assertJsonPath('user.id', $desk->id)
            ->assertJsonPath('user.is_platform_admin', false)
            ->assertJsonCount(1, 'shops')
            ->assertJsonPath('shops.0.id', $fixtures->shop('alpha')->id)
            ->assertJsonPath('shops.0.slug', 'alpha-repairs')
            ->assertJsonPath('shops.0.role', 'front_desk')
            ->assertJsonCount(1, 'shops.0.branches')
            ->assertJsonPath('shops.0.branches.0.id', $fixtures->branch('alpha_main')->id)
            ->assertJsonPath('shops.0.branches.0.name', 'Alpha Main');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_multi_shop_user_sees_both_memberships_and_branches(): void
    {
        $fixtures = TenantFixtures::create();
        $desk = $fixtures->user('multi_shop_desk');

        $response = $this->actingAs($desk)
            ->getJson('/api/counter/v1/session')
            ->assertOk()
            ->assertJsonCount(2, 'shops')
            ->assertJsonPath('shops.0.slug', 'alpha-repairs')
            ->assertJsonPath('shops.0.role', 'front_desk')
            ->assertJsonPath('shops.0.branches.0.id', $fixtures->branch('alpha_main')->id)
            ->assertJsonPath('shops.1.slug', 'beta-repairs')
            ->assertJsonPath('shops.1.role', 'front_desk')
            ->assertJsonPath('shops.1.branches.0.id', $fixtures->branch('beta_main')->id);

        $this->assertSame(
            ['alpha-repairs', 'beta-repairs'],
            array_column($response->json('shops'), 'slug'),
        );
    }

    public function test_owner_sees_all_active_branches_in_deterministic_order(): void
    {
        $fixtures = TenantFixtures::create();

        $response = $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson('/api/counter/v1/session')
            ->assertOk()
            ->assertJsonCount(1, 'shops')
            ->assertJsonPath('shops.0.role', 'owner')
            ->assertJsonCount(2, 'shops.0.branches');

        $this->assertSame(
            ['Alpha Annex', 'Alpha Main'],
            array_column($response->json('shops.0.branches'), 'name'),
        );

        $this->assertNotContains(
            $fixtures->branch('alpha_inactive')->id,
            array_column($response->json('shops.0.branches'), 'id'),
        );
    }

    public function test_platform_privilege_alone_adds_no_shop_scope(): void
    {
        $fixtures = TenantFixtures::create();
        $admin = $fixtures->user('platform_admin');

        $this->actingAs($admin)
            ->getJson('/api/counter/v1/session')
            ->assertOk()
            ->assertJsonPath('user.is_platform_admin', true)
            ->assertJsonCount(0, 'shops');
    }

    public function test_disabled_membership_grant_and_branch_cases_are_excluded(): void
    {
        $fixtures = TenantFixtures::create();

        foreach ([
            'alpha_disabled_desk',
            'alpha_disabled_grant_desk',
            'alpha_inactive_branch_desk',
        ] as $userKey) {
            $this->actingAs($fixtures->user($userKey))
                ->getJson('/api/counter/v1/session')
                ->assertOk()
                ->assertJsonCount(0, 'shops');
        }
    }

    public function test_session_csrf_token_matches_the_session(): void
    {
        $fixtures = TenantFixtures::create();

        $response = $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson('/api/counter/v1/session')
            ->assertOk();

        $this->assertSame(session()->token(), $response->json('csrf_token'));
    }
}
