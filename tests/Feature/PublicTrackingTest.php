<?php

namespace Tests\Feature;

use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\RepairTrackingToken;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class PublicTrackingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_tracking_renders_only_public_fields_with_protective_headers(): void
    {
        $fixtures = TenantFixtures::create();
        $repair = $this->createRepair($fixtures, 'Private Customer Name');

        $response = $this->get($this->trackingUrl($fixtures, $repair))
            ->assertOk()
            ->assertSee('Alpha Repairs')
            ->assertSee('Repair status')
            ->assertSee('Received')
            ->assertSee('Refresh status')
            ->assertSee('Times shown in Africa/Accra')
            ->assertSee('noindex, nofollow', false)
            ->assertDontSee('Private Customer Name')
            ->assertDontSee('+233240000001')
            ->assertDontSee('Will not charge')
            ->assertDontSee('RS-000001')
            ->assertDontSee('<script', false);

        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSameOriginAssets($response);
    }

    public function test_status_change_appears_on_refresh_and_keeps_the_history(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Timeline Customer');

        $this->get($this->trackingUrl($fixtures, $repair))
            ->assertOk()
            ->assertSee('Received')
            ->assertDontSee('Under Diagnosis');

        app(ChangeRepairStatus::class)->handle($repair->repair, 'diagnosing', 1, $owner);

        $this->get($this->trackingUrl($fixtures, $repair))
            ->assertOk()
            ->assertSee('Under Diagnosis')
            ->assertSee('Received')
            ->assertSee('Current status');
    }

    public function test_timestamps_are_utc_machine_readable_and_locally_displayed(): void
    {
        $fixtures = TenantFixtures::create();
        $repair = $this->createRepair($fixtures, 'Timestamp Customer');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            RepairStatusEvent::query()
                ->where('repair_id', $repair->repair->id)
                ->update(['created_at' => Carbon::parse('2026-11-10 12:00:00', 'UTC')]);
        });

        $this->get($this->trackingUrl($fixtures, $repair))
            ->assertOk()
            ->assertSee('datetime="2026-11-10T12:00:00+00:00"', false)
            ->assertSee('10 Nov 2026, 12:00');
    }

    public function test_public_labels_are_escaped_when_rendered(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepair($fixtures, 'Escaped Customer');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures): void {
            RepairStatus::query()
                ->where('shop_id', $fixtures->shop('alpha')->id)
                ->where('key', 'diagnosing')
                ->update(['public_label' => '<script>alert(1)</script>']);
        });

        app(ChangeRepairStatus::class)->handle($repair->repair, 'diagnosing', 1, $owner);

        $this->get($this->trackingUrl($fixtures, $repair))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_unknown_suspended_revoked_and_wrong_shop_tokens_return_404(): void
    {
        $fixtures = TenantFixtures::create();
        $repair = $this->createRepair($fixtures, 'Scoped Token Customer');
        $token = $this->tokenFor($fixtures, $repair);

        $this->get('/s/alpha-repairs/t/'.str_repeat('a', 32))->assertNotFound();

        $this->get('/s/beta-repairs/t/'.$token)
            ->assertNotFound()
            ->assertDontSee('Alpha Repairs');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            RepairTrackingToken::query()
                ->where('repair_id', $repair->repair->id)
                ->update(['revoked_at' => now()]);
        });

        $this->get($this->trackingUrl($fixtures, $repair))->assertNotFound();

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            RepairTrackingToken::query()
                ->where('repair_id', $repair->repair->id)
                ->update(['revoked_at' => null, 'rotated_at' => now()]);
        });

        $this->get($this->trackingUrl($fixtures, $repair))->assertNotFound();

        app(ShopLifecycle::class)->suspend(
            $fixtures->shop('alpha'),
            $fixtures->user('platform_admin'),
        );

        $this->get($this->trackingUrl($fixtures, $repair))
            ->assertNotFound()
            ->assertDontSee('Alpha Repairs');
    }

    public function test_public_tracking_is_throttled_per_shop_and_ip(): void
    {
        $fixtures = TenantFixtures::create();
        $repair = $this->createRepair($fixtures, 'Throttle Customer');
        $url = $this->trackingUrl($fixtures, $repair);

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->get($url)->assertOk();
        }

        $this->get($url)->assertStatus(429);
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

    private function trackingUrl(TenantFixtureSet $fixtures, RepairIntakeResult $repair): string
    {
        return '/s/alpha-repairs/t/'.$this->tokenFor($fixtures, $repair);
    }

    private function assertSameOriginAssets(TestResponse $response): void
    {
        $html = (string) $response->getContent();

        preg_match_all('~(?:src|href)="([^"]+)"~i', $html, $matches);

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        foreach ($matches[1] as $url) {
            if (! str_starts_with($url, 'http')) {
                continue;
            }

            $this->assertSame($appHost, parse_url($url, PHP_URL_HOST), "External asset found: {$url}");
        }

        $response->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('googletagmanager')
            ->assertDontSee('cdn.jsdelivr')
            ->assertDontSee('<script', false);
    }
}
