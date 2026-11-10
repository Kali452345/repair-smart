<?php

namespace Tests\Feature;

use App\Models\CounterOperation;
use App\Models\Repair;
use App\Models\RepairChange;
use App\Models\RepairStatusEvent;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class CounterHttpContractTest extends TestCase
{
    use DatabaseTransactions;

    public function test_full_counter_contract_with_lost_response_replay(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $this->post('/login', [
            'email' => $owner->email,
            'password' => $fixtures->password,
        ])->assertRedirect('/account');

        $this->assertAuthenticatedAs($owner);

        $sizes = [];

        $session = $this->getJson('/api/counter/v1/session')->assertOk();
        $sizes['session'] = $this->responseSize($session);
        $shop = $session->json('shops.0');

        $this->assertSame('alpha-repairs', $shop['slug']);

        $mainBranch = collect($shop['branches'])->firstWhere('name', 'Alpha Main');

        $this->assertNotNull($mainBranch);
        $this->assertSame($fixtures->branch('alpha_main')->id, $mainBranch['id']);

        $branchId = $mainBranch['id'];
        $base = '/api/counter/v1/shops/alpha-repairs/branches/'.$branchId;

        $bootstrap = $this->getJson($base.'/bootstrap')->assertOk();
        $sizes['bootstrap'] = $this->responseSize($bootstrap);

        $this->assertSame('0', $bootstrap->json('cursor'));
        $this->assertCount(0, $bootstrap->json('recent'));

        $opId = Str::uuid7()->toString();
        $repairId = Str::uuid7()->toString();
        $intakePayload = [
            'op_id' => $opId,
            'type' => 'intake',
            'repair_id' => $repairId,
            'expected_version' => null,
            'data' => [
                'customer' => ['name' => 'Contract Customer', 'phone' => '0240000001'],
                'device' => [
                    'type' => 'phone',
                    'brand' => 'Example',
                    'model' => 'Demo 1',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Will not charge',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
        ];

        $intake = $this->postJson($base.'/commands', $intakePayload, ['Origin' => $this->origin()])
            ->assertOk()
            ->assertJsonPath('op_id', $opId)
            ->assertJsonPath('repair_id', $repairId)
            ->assertJsonPath('version', 1)
            ->assertJsonPath('reference', 'RS-000001');
        $sizes['receipt'] = $this->responseSize($intake);

        $replayedIntake = $this->postJson($base.'/commands', $intakePayload, ['Origin' => $this->origin()])
            ->assertOk();

        $this->assertSame($intake->json(), $replayedIntake->json());

        $statusOpId = Str::uuid7()->toString();
        $statusPayload = [
            'op_id' => $statusOpId,
            'type' => 'set_status',
            'repair_id' => $repairId,
            'expected_version' => 1,
            'data' => ['status' => 'diagnosing'],
        ];

        $status = $this->postJson($base.'/commands', $statusPayload, ['Origin' => $this->origin()])
            ->assertOk()
            ->assertJsonPath('version', 2)
            ->assertJsonPath('reference', 'RS-000001');
        $sizes['status_receipt'] = $this->responseSize($status);

        $replayedStatus = $this->postJson($base.'/commands', $statusPayload, ['Origin' => $this->origin()])
            ->assertOk();

        $this->assertSame($status->json(), $replayedStatus->json());

        $changes = $this->getJson($base.'/changes?after=0')->assertOk();
        $sizes['changes'] = $this->responseSize($changes);

        $this->assertCount(2, $changes->json('changes'));
        $this->assertSame(['1', '2'], array_column($changes->json('changes'), 'seq'));

        $lookup = $this->getJson($base.'/lookup?mode=repair&q=RS-000001')->assertOk();
        $sizes['lookup'] = $this->responseSize($lookup);

        $this->assertCount(1, $lookup->json('results'));
        $this->assertSame('diagnosing', $lookup->json('results.0.status_key'));

        $detail = $this->getJson($base.'/repairs/'.$repairId)->assertOk();
        $sizes['detail'] = $this->responseSize($detail);

        $this->assertSame('diagnosing', $detail->json('repair.status_key'));
        $this->assertSame(2, $detail->json('repair.version'));

        $config = $this->getJson($base.'/config')->assertOk();
        $sizes['config'] = $this->responseSize($config);

        $this->assertSame(1, $config->json('settings_revision'));

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repairId): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $repairId)->count());
            $this->assertSame(2, CounterOperation::query()->count());
            $this->assertSame(2, RepairChange::query()->count());
            $this->assertSame('diagnosing', Repair::query()->whereKey($repairId)->value('status_key'));
        });

        $this->assertLessThan(2_048, $sizes['session']);
        $this->assertLessThan(2_048, $sizes['receipt']);
        $this->assertLessThan(2_048, $sizes['status_receipt']);
        $this->assertLessThan(4_096, $sizes['detail']);
        $this->assertLessThan(4_096, $sizes['config']);
        $this->assertLessThan(8_192, $sizes['lookup']);
        $this->assertLessThan(32_768, $sizes['bootstrap']);
        $this->assertLessThan(32_768, $sizes['changes']);

        fwrite(STDERR, 'COUNTER_RESPONSE_SIZES='.json_encode($sizes).PHP_EOL);
    }

    public function test_documented_csrf_and_rate_limit_responses(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        Route::middleware('counter')->get('/api/counter/v1/_test/csrf', function (): never {
            throw new TokenMismatchException('Synthetic CSRF mismatch.');
        });

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/_test/csrf')
            ->assertStatus(419)
            ->assertJsonPath('error.code', 'CSRF_EXPIRED');

        $branch = $fixtures->branch('alpha_main');
        $lookupUrl = '/api/counter/v1/shops/alpha-repairs/branches/'.$branch->id.'/lookup?mode=customer&q=Rate+Limit';

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->actingAs($owner)->getJson($lookupUrl)->assertOk();
        }

        $limited = $this->actingAs($owner)->getJson($lookupUrl);

        $limited
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
    }

    private function responseSize($response): int
    {
        return strlen((string) $response->getContent());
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
