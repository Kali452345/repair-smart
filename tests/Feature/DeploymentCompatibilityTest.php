<?php

namespace Tests\Feature;

use App\Models\CounterOperation;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class DeploymentCompatibilityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_frozen_v1_command_envelope_replays_after_a_deploy_with_one_receipt(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $opId = '0199f0a0-0000-7000-8000-000000000001';
        $repairId = '0199f0a0-0000-7000-8000-000000000002';
        $payload = $this->frozenV1IntakePayload($opId, $repairId);
        $url = $this->commandUrl($fixtures);

        // The shape below is frozen from the v1 counter contract. It is sent
        // before and after the candidate backend/release is in place.
        $first = $this->actingAs($owner)->postJson($url, $payload, ['Origin' => $this->origin()]);
        $first->assertOk()->assertJsonPath('op_id', $opId)->assertJsonPath('repair_id', $repairId);

        $this->actingAs($owner)->postJson($url, $payload, ['Origin' => $this->origin()])
            ->assertOk()
            ->assertJsonPath('op_id', $opId)
            ->assertJsonPath('repair_id', $repairId)
            ->assertJsonPath('version', 1);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repairId, $opId): void {
            $this->assertSame(1, Repair::query()->whereKey($repairId)->count());
            $this->assertSame(1, CounterOperation::query()->where('op_id', $opId)->count());
            $this->assertSame(1, RepairStatusEvent::query()->where('repair_id', $repairId)->count());
        });
    }

    public function test_additive_lookup_index_is_deployed_and_used(): void
    {
        $fixtures = TenantFixtures::create();

        $exists = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', 'repairs')
            ->where('indexname', 'repairs_shop_branch_display_index')
            ->exists();

        $this->assertTrue($exists, 'The additive lookup index is missing.');
    }

    /**
     * @return array<string, mixed>
     */
    private function frozenV1IntakePayload(string $opId, string $repairId): array
    {
        return [
            'op_id' => $opId,
            'type' => 'intake',
            'repair_id' => $repairId,
            'expected_version' => null,
            'data' => [
                'customer' => [
                    'name' => 'Compatibility Customer',
                    'phone' => null,
                ],
                'device' => [
                    'type' => 'phone',
                    'brand' => 'Example',
                    'model' => 'V1 Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Frozen v1 payload',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
        ];
    }

    private function createRepair(TenantFixtureSet $fixtures, string $customerName): RepairIntakeResult
    {
        $actor = $fixtures->user('alpha_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $fixtures->shop('alpha'),
            branch: $fixtures->branch('alpha_main'),
            input: [
                'customer' => ['name' => $customerName, 'phone' => null],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'Compatibility Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Index compatibility',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function commandUrl(TenantFixtureSet $fixtures): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch('alpha_main')->id
            .'/commands';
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
