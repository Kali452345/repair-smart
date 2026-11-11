<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Invitations\InvitationIssuer;
use App\Models\CounterOperation;
use App\Models\RepairTrackingToken;
use App\Models\User;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use App\Tracking\TrackingTokenManager;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class AuthorizationMatrixTest extends TestCase
{
    use DatabaseTransactions;

    private TenantFixtureSet $fixtures;

    private RepairIntakeResult $alphaRepair;

    private RepairIntakeResult $betaRepair;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->fixtures = TenantFixtures::create();
        $this->alphaRepair = $this->createRepair('alpha', 'alpha_main', 'Matrix Alpha Customer');
        $this->betaRepair = $this->createRepair('beta', 'beta_main', 'Matrix Beta Customer');

        $this->seedCounterOperation('alpha', $this->alphaRepair);
        $this->seedCounterOperation('beta', $this->betaRepair);
    }

    public function test_counter_api_authorization_matrix_has_no_side_effects(): void
    {
        $before = $this->snapshot();

        $alphaMain = $this->counterRoutes(
            'alpha-repairs',
            $this->fixtures->branch('alpha_main')->id,
            $this->alphaRepair->repair->id,
        );
        $alphaAnnex = $this->counterRoutes(
            'alpha-repairs',
            $this->fixtures->branch('alpha_annex')->id,
            $this->alphaRepair->repair->id,
        );
        $betaMain = $this->counterRoutes(
            'beta-repairs',
            $this->fixtures->branch('beta_main')->id,
            $this->betaRepair->repair->id,
        );

        // Anonymous: every counter route requires a session.
        $this->getJson('/api/counter/v1/session')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        foreach (array_merge($alphaMain, $betaMain) as $route) {
            $response = $this->request(null, $route[0], $route[1]);

            $response->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
        }

        // Platform privilege alone adds no tenant scope.
        $admin = $this->fixtures->user('platform_admin');
        $this->getJsonAs($admin, '/api/counter/v1/session')
            ->assertOk()
            ->assertJsonCount(0, 'shops');

        $this->assertAllDenied($admin, array_merge($alphaMain, $alphaAnnex, $betaMain));

        // Alpha owner: all active Alpha branches for reads; Beta is denied.
        $owner = $this->fixtures->user('alpha_owner');
        $this->assertAllAllowed($owner, $this->withoutCommands($alphaMain));
        $this->assertAllAllowed($owner, $this->withoutCommands($alphaAnnex, ['detail', 'tracking-link']));
        $this->assertAllDenied($owner, $betaMain);

        // Beta owner: Beta reads allowed; Alpha denied.
        $betaOwner = $this->fixtures->user('beta_owner');
        $this->assertAllAllowed($betaOwner, $this->withoutCommands($betaMain));
        $this->assertAllDenied($betaOwner, $alphaMain);

        // Main-only front desk: Alpha Main allowed, Annex/Beta denied.
        $desk = $this->fixtures->user('alpha_main_desk');
        $this->assertAllAllowed($desk, $this->withoutCommands($alphaMain));
        $this->assertAllDenied($desk, $alphaAnnex);
        $this->assertAllDenied($desk, $betaMain);

        // Multi-shop user: both authorized branches work; direct cross-shop IDs do not.
        $multi = $this->fixtures->user('multi_shop_desk');
        $this->assertAllAllowed($multi, $this->withoutCommands($alphaMain));
        $this->assertAllAllowed($multi, $this->withoutCommands($betaMain));

        $this->assertAllDenied($multi, $this->counterRoutes(
            'alpha-repairs',
            $this->fixtures->branch('beta_main')->id,
            $this->betaRepair->repair->id,
        ));
        $this->assertAllDenied($multi, $this->counterRoutes(
            'beta-repairs',
            $this->fixtures->branch('alpha_main')->id,
            $this->alphaRepair->repair->id,
        ));

        // Disabled membership, disabled grant, and inactive branch have no counter scope.
        foreach ([
            'alpha_disabled_desk',
            'alpha_disabled_grant_desk',
            'alpha_inactive_branch_desk',
        ] as $actorKey) {
            $actor = $this->fixtures->user($actorKey);

            $this->getJsonAs($actor, '/api/counter/v1/session')
                ->assertOk()
                ->assertJsonCount(0, 'shops');

            $this->assertAllDenied($actor, array_merge($alphaMain, $alphaAnnex, $betaMain));
        }

        $this->assertSame($before, $this->snapshot(), 'Denied counter requests changed persisted data.');
    }

    public function test_platform_admin_panel_matrix(): void
    {
        $before = $this->snapshot();
        $admin = $this->fixtures->user('platform_admin');

        $this->assertPanelAllowed($admin, $this->platformPanelPaths());
        $this->assertPanelDenied($admin, $this->shopPanelPaths('alpha-repairs'));
        $this->assertPanelDenied($admin, $this->shopPanelPaths('beta-repairs'));

        $this->assertSame($before, $this->snapshot(), 'Denied platform-admin panel requests changed persisted data.');
    }

    public function test_alpha_owner_panel_matrix(): void
    {
        $before = $this->snapshot();
        $owner = $this->fixtures->user('alpha_owner');

        $this->assertPanelAllowed($owner, $this->shopPanelPaths('alpha-repairs'));
        $this->assertPanelNotFound($owner, $this->shopPanelPaths('beta-repairs'));
        $this->assertPanelDenied($owner, $this->platformPanelPaths());

        $this->assertSame($before, $this->snapshot(), 'Denied Alpha-owner panel requests changed persisted data.');
    }

    public function test_beta_owner_panel_matrix(): void
    {
        $before = $this->snapshot();
        $owner = $this->fixtures->user('beta_owner');

        $this->assertPanelAllowed($owner, $this->shopPanelPaths('beta-repairs'));
        $this->assertPanelNotFound($owner, $this->shopPanelPaths('alpha-repairs'));
        $this->assertPanelDenied($owner, $this->platformPanelPaths());

        $this->assertSame($before, $this->snapshot(), 'Denied Beta-owner panel requests changed persisted data.');
    }

    public function test_front_desk_and_disabled_panel_matrix(): void
    {
        $before = $this->snapshot();

        foreach ([
            'alpha_main_desk',
            'multi_shop_desk',
            'alpha_disabled_desk',
            'alpha_disabled_grant_desk',
            'alpha_inactive_branch_desk',
        ] as $actorKey) {
            $actor = $this->fixtures->user($actorKey);

            $this->assertPanelDenied($actor, $this->shopPanelPaths('alpha-repairs'));
            $this->assertPanelDenied($actor, $this->shopPanelPaths('beta-repairs'));
            $this->assertPanelDenied($actor, $this->platformPanelPaths());
        }

        $this->assertSame($before, $this->snapshot(), 'Denied front-desk/disabled panel requests changed persisted data.');
    }

    public function test_guests_are_redirected_from_all_panel_paths(): void
    {
        $paths = array_merge(
            $this->platformPanelPaths(),
            $this->shopPanelPaths('alpha-repairs'),
            $this->shopPanelPaths('beta-repairs'),
        );

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_tracking_and_invitation_token_paths_fail_closed(): void
    {
        $alpha = $this->fixtures->shop('alpha');
        $beta = $this->fixtures->shop('beta');
        $alphaToken = $this->currentToken($alpha->id, $this->alphaRepair->repair->id);

        $before = $this->snapshot();

        $this->get('/s/alpha-repairs/t/'.$alphaToken)->assertOk();
        $this->get('/s/beta-repairs/t/'.$alphaToken)->assertNotFound();
        $this->get('/s/alpha-repairs/t/'.Str::random(32))->assertNotFound();

        $this->assertSame($before, $this->snapshot(), 'Denied tracking-token requests changed persisted data.');

        $rotated = app(TrackingTokenManager::class)->rotate(
            $this->alphaRepair->repair,
            $this->fixtures->user('alpha_owner'),
        );

        $this->get('/s/alpha-repairs/t/'.$alphaToken)->assertNotFound();
        $this->get('/s/alpha-repairs/t/'.$rotated->token)->assertOk();

        $this->assertTrue(app(TrackingTokenManager::class)->revoke(
            $this->alphaRepair->repair,
            $this->fixtures->user('alpha_owner'),
        ));

        $this->get('/s/alpha-repairs/t/'.$rotated->token)->assertNotFound();

        $issuer = app(InvitationIssuer::class);
        $admin = $this->fixtures->user('platform_admin');
        $invitation = $issuer->issue(
            $alpha,
            MembershipRole::Owner,
            'matrix.invitee@example.test',
            $admin,
        );

        $wrong = $this->fixtures->user('beta_owner');
        $beforeWrongRedeem = $this->snapshot();

        $this->actingAs($wrong)
            ->post(route('invite.redeem', ['token' => $invitation->token]), [
                'name' => 'Wrong Identity',
                'password' => 'invitation-password-123',
                'password_confirmation' => 'invitation-password-123',
            ])
            ->assertForbidden();

        $this->assertNull($invitation->invitation->fresh()->used_at);
        $this->assertSame($beforeWrongRedeem, $this->snapshot(), 'Wrong-identity invitation redeem changed persisted data.');

        $expired = $issuer->issue(
            $alpha,
            MembershipRole::Owner,
            'matrix.expired@example.test',
            $admin,
        );
        $expired->invitation->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->get($expired->url())->assertNotFound();
        $this->post(route('invite.redeem', ['token' => $expired->token]))->assertNotFound();

        // Suspending a shop makes its public token fail closed.
        app(ShopLifecycle::class)->suspend($alpha, $admin);
        $this->get('/s/alpha-repairs/t/'.$rotated->token)->assertNotFound();
        $this->get('/s/beta-repairs/t/'.$alphaToken)->assertNotFound();
    }

    public function test_runtime_role_is_isolated_across_all_tenant_tables(): void
    {
        $alpha = $this->fixtures->shop('alpha');
        $beta = $this->fixtures->shop('beta');
        $tables = [
            'branches',
            'shop_settings',
            'repair_statuses',
            'customers',
            'devices',
            'repairs',
            'repair_status_events',
            'repair_changes',
            'counter_operations',
            'repair_tracking_tokens',
            'sms_outbox',
        ];

        foreach ($tables as $table) {
            $this->assertSame(0, DB::table($table)->count(), "{$table} was visible without tenant context.");
        }

        app(TenantContext::class)->run($alpha->id, function () use ($tables, $beta): void {
            foreach ($tables as $table) {
                $this->assertGreaterThan(0, DB::table($table)->count(), "{$table} had no Alpha fixture data.");
                $this->assertSame(
                    0,
                    DB::table($table)->where('shop_id', $beta->id)->count(),
                    "{$table} exposed Beta rows in the Alpha context.",
                );
            }
        });

        app(TenantContext::class)->run($beta->id, function () use ($tables, $alpha): void {
            foreach ($tables as $table) {
                $this->assertGreaterThan(0, DB::table($table)->count(), "{$table} had no Beta fixture data.");
                $this->assertSame(
                    0,
                    DB::table($table)->where('shop_id', $alpha->id)->count(),
                    "{$table} exposed Alpha rows in the Beta context.",
                );
            }
        });

        $threw = false;

        app(TenantContext::class)->run($alpha->id, function () use ($beta, &$threw): void {
            try {
                DB::transaction(function () use ($beta): void {
                    DB::table('branches')->insert([
                        'id' => Str::uuid7()->toString(),
                        'shop_id' => $beta->id,
                        'name' => 'Cross-Shop Branch',
                        'active' => true,
                        'next_display_number' => 1,
                        'change_cursor' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });
            } catch (QueryException) {
                $threw = true;
            }
        });

        $this->assertTrue($threw, 'A cross-shop branch insert was not rejected by RLS.');

        app(TenantContext::class)->run($beta->id, function (): void {
            $this->assertSame(0, DB::table('branches')->where('name', 'Cross-Shop Branch')->count());
        });
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function counterRoutes(string $shopSlug, string $branchId, string $repairId): array
    {
        $base = "/api/counter/v1/shops/{$shopSlug}/branches/{$branchId}";

        return [
            ['GET', "{$base}/bootstrap"],
            ['GET', "{$base}/changes?after=0"],
            ['GET', "{$base}/config"],
            ['GET', "{$base}/lookup?mode=customer&q=Matrix"],
            ['GET', "{$base}/repairs/{$repairId}"],
            ['GET', "{$base}/repairs/{$repairId}/tracking-link"],
            ['POST', "{$base}/commands"],
        ];
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $routes
     * @param  array<int, string>  $except
     * @return array<int, array{0: string, 1: string}>
     */
    private function withoutCommands(array $routes, array $except = []): array
    {
        return array_values(array_filter(
            $routes,
            fn (array $route): bool => $route[0] !== 'POST'
                && ! in_array($this->routeName($route[1]), $except, true),
        ));
    }

    private function routeName(string $url): string
    {
        return match (true) {
            str_ends_with($url, '/bootstrap') => 'bootstrap',
            str_contains($url, '/changes') => 'changes',
            str_ends_with($url, '/config') => 'config',
            str_contains($url, '/lookup') => 'lookup',
            str_contains($url, '/tracking-link') => 'tracking-link',
            str_contains($url, '/repairs/') => 'detail',
            default => 'commands',
        };
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $routes
     */
    private function assertAllAllowed(User $actor, array $routes): void
    {
        foreach ($routes as [$method, $url]) {
            $this->request($actor, $method, $url)->assertOk();
        }
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $routes
     */
    private function assertAllDenied(User $actor, array $routes): void
    {
        foreach ($routes as [$method, $url]) {
            $response = $this->request($actor, $method, $url);

            $this->assertContains(
                $response->status(),
                [403, 404],
                "{$actor->email} received {$response->status()} for {$method} {$url}.",
            );
            $this->assertContains(
                $response->json('error.code'),
                ['FORBIDDEN', 'NOT_FOUND'],
                "{$actor->email} received an unexpected error for {$method} {$url}.",
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function platformPanelPaths(): array
    {
        return [
            '/platform',
            '/platform/settings',
            '/platform/shops',
            '/platform/shops/create',
            '/platform/invite-owner',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function shopPanelPaths(string $shopSlug): array
    {
        return [
            "/shop/{$shopSlug}",
            "/shop/{$shopSlug}/branches",
            "/shop/{$shopSlug}/branches/create",
            "/shop/{$shopSlug}/invite-staff",
            "/shop/{$shopSlug}/settings",
            "/shop/{$shopSlug}/shop-memberships",
            "/shop/{$shopSlug}/tracking-links",
            "/shop/{$shopSlug}/workflow",
        ];
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function assertPanelAllowed(User $actor, array $paths): void
    {
        foreach ($paths as $path) {
            $response = $this->actAsPanelUser($actor)->get($path);

            $this->assertSame(
                200,
                $response->status(),
                "{$actor->email} received {$response->status()} for {$path}; redirect: "
                    .($response->headers->get('Location') ?? 'none'),
            );
        }
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function assertPanelDenied(User $actor, array $paths): void
    {
        foreach ($paths as $path) {
            $response = $this->actAsPanelUser($actor)->get($path);

            $this->assertContains(
                $response->status(),
                [403, 404],
                "{$actor->email} received {$response->status()} for {$path}.",
            );
        }
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function assertPanelNotFound(User $actor, array $paths): void
    {
        foreach ($paths as $path) {
            $this->actAsPanelUser($actor)->get($path)->assertNotFound();
        }
    }

    private function actAsPanelUser(User $actor): self
    {
        $this->app['auth']->forgetGuards();
        Filament::setCurrentPanel(null);
        Filament::setTenant(null, true);
        $this->actingAs($actor);

        return $this;
    }

    private function request(?User $actor, string $method, string $url): TestResponse
    {
        $client = $actor ? $this->actingAs($actor) : $this;

        if ($method === 'GET') {
            return $client->getJson($url);
        }

        return $client->postJson($url, $this->commandPayload(), ['Origin' => $this->origin()]);
    }

    private function getJsonAs(User $actor, string $url): TestResponse
    {
        return $this->actingAs($actor)->getJson($url);
    }

    /**
     * @return array<string, mixed>
     */
    private function commandPayload(): array
    {
        return [
            'op_id' => Str::uuid7()->toString(),
            'type' => 'intake',
            'repair_id' => Str::uuid7()->toString(),
            'expected_version' => null,
            'data' => [
                'customer' => [
                    'name' => 'Matrix Intruder',
                    'phone' => '0240000001',
                ],
                'device' => [
                    'type' => 'phone',
                    'brand' => 'Example',
                    'model' => 'Intrusion Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Should not be created',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
        ];
    }

    private function createRepair(string $shopKey, string $branchKey, string $customerName): RepairIntakeResult
    {
        $shop = $this->fixtures->shop($shopKey);
        $branch = $this->fixtures->branch($branchKey);
        $actor = $this->fixtures->user($shopKey.'_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $shop,
            branch: $branch,
            input: [
                'customer' => ['name' => $customerName, 'phone' => '0240000001'],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'Matrix Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Matrix fixture',
                'condition_note' => null,
                'sms_opt_in' => true,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function seedCounterOperation(string $shopKey, RepairIntakeResult $result): void
    {
        $shop = $this->fixtures->shop($shopKey);

        app(TenantContext::class)->run($shop->id, function () use ($shop, $result): void {
            CounterOperation::create([
                'shop_id' => $shop->id,
                'branch_id' => $result->branch->id,
                'op_id' => Str::uuid7()->toString(),
                'actor_user_id' => null,
                'command_type' => 'intake',
                'command_digest' => hash('sha256', $result->repair->id),
                'repair_id' => $result->repair->id,
                'result' => ['version' => $result->repair->version],
                'accepted_at' => now(),
            ]);
        });
    }

    private function currentToken(string $shopId, string $repairId): string
    {
        return app(TenantContext::class)->run($shopId, function () use ($shopId, $repairId): string {
            $token = RepairTrackingToken::query()
                ->where('shop_id', $shopId)
                ->where('repair_id', $repairId)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->sole();

            return app(TrackingTokenIssuer::class)->reveal($token);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(): array
    {
        $globalTables = [
            'shops',
            'users',
            'shop_memberships',
            'membership_branch_grants',
            'shop_invitations',
            'shop_invitation_branches',
            'audit_events',
        ];
        $tenantTables = [
            'branches',
            'shop_settings',
            'repair_statuses',
            'customers',
            'devices',
            'repairs',
            'repair_status_events',
            'repair_changes',
            'counter_operations',
            'repair_tracking_tokens',
            'sms_outbox',
        ];
        $snapshot = [];

        foreach ($globalTables as $table) {
            $snapshot["global:{$table}"] = DB::table($table)->count();
        }

        foreach (['alpha', 'beta'] as $shopKey) {
            $snapshot[$shopKey] = app(TenantContext::class)->run(
                $this->fixtures->shop($shopKey)->id,
                function () use ($tenantTables): array {
                    $counts = [];

                    foreach ($tenantTables as $table) {
                        $counts[$table] = DB::table($table)->count();
                    }

                    return $counts;
                },
            );
        }

        return $snapshot;
    }

    private function origin(): string
    {
        $parts = parse_url((string) config('app.url'));

        $origin = strtolower($parts['scheme']).'://'.strtolower($parts['host']);

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
