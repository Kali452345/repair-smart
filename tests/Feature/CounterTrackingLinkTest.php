<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\RepairTrackingToken;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class CounterTrackingLinkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authorized_staff_receives_the_current_tracking_link(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Link Customer');
        $token = $this->tokenFor($fixtures, $repair);

        $response = $this->actingAs($owner)
            ->getJson($this->linkUrl($fixtures, $repair))
            ->assertOk()
            ->assertJsonPath('repair_id', $repair->repair->id)
            ->assertJsonPath('url', rtrim((string) config('app.url'), '/').'/s/alpha-repairs/t/'.$token);

        $this->assertSame(['repair_id', 'url'], array_keys($response->json()));

        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(parse_url($response->json('url'), PHP_URL_PATH))
            ->assertOk()
            ->assertDontSee('Link Customer');
    }

    public function test_link_url_is_built_from_the_trusted_origin_not_the_host_header(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Host Customer');

        $response = $this->actingAs($owner)
            ->getJson($this->linkUrl($fixtures, $repair), [
                'Host' => 'evil.example',
                'X-Forwarded-Host' => 'evil.example',
            ])
            ->assertOk();

        $url = $response->json('url');

        $this->assertStringStartsWith(rtrim((string) config('app.url'), '/').'/', $url);
        $this->assertStringNotContainsString('evil.example', $url);
    }

    public function test_link_generation_denies_wrong_scope_and_unauthenticated_requests(): void
    {
        $fixtures = TenantFixtures::create();
        $repair = $this->createRepair($fixtures, 'Scope Customer');
        $path = $this->linkUrl($fixtures, $repair);

        $this->getJson($path)
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->actingAs($fixtures->user('beta_owner'))
            ->getJson($path)
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson('/api/counter/v1/shops/alpha-repairs/branches/'
                .$fixtures->branch('alpha_annex')->id
                .'/repairs/'.$repair->repair->id
                .'/tracking-link')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        app(ShopLifecycle::class)->suspend(
            $fixtures->shop('alpha'),
            $fixtures->user('platform_admin'),
        );

        $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson($path)
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_link_response_and_audit_do_not_leak_the_token_into_logs(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Audit Customer');
        $token = $this->tokenFor($fixtures, $repair);

        $this->actingAs($owner)
            ->getJson($this->linkUrl($fixtures, $repair))
            ->assertOk();

        $this->assertSame(
            0,
            AuditEvent::query()
                ->get()
                ->filter(fn (AuditEvent $event): bool => str_contains(
                    json_encode($event->only(['summary', 'changed_fields', 'target_id'])),
                    $token,
                ))
                ->count(),
        );
    }

    private function createRepair(TenantFixtureSet $fixtures, string $customerName): RepairIntakeResult
    {
        $actor = $fixtures->user('alpha_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $fixtures->shop('alpha'),
            branch: $fixtures->branch('alpha_main'),
            input: [
                'customer' => ['name' => $customerName, 'phone' => '0240000001'],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'Demo 1',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Will not charge',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function tokenFor(TenantFixtureSet $fixtures, RepairIntakeResult $repair): string
    {
        return app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): string {
            $token = RepairTrackingToken::query()
                ->where('repair_id', $repair->repair->id)
                ->sole();

            return app(TrackingTokenIssuer::class)->reveal($token);
        });
    }

    private function linkUrl(TenantFixtureSet $fixtures, RepairIntakeResult $repair): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch('alpha_main')->id
            .'/repairs/'.$repair->repair->id
            .'/tracking-link';
    }
}
