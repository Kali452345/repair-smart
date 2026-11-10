<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CounterOperation;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class CounterIntakeCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_intake_command_returns_receipt_and_creates_atomic_records(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $opId = Str::uuid7()->toString();
        $repairId = Str::uuid7()->toString();

        $response = $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $this->payload($opId, $repairId),
            ['Origin' => $this->origin()],
        );

        $response
            ->assertOk()
            ->assertJsonStructure(['op_id', 'repair_id', 'version', 'reference', 'accepted_at'])
            ->assertJsonPath('op_id', $opId)
            ->assertJsonPath('repair_id', $repairId)
            ->assertJsonPath('version', 1)
            ->assertJsonPath('reference', 'RS-000001');

        $this->assertSame(
            ['accepted_at', 'op_id', 'reference', 'repair_id', 'version'],
            collect(array_keys($response->json()))->sort()->values()->all(),
        );

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repairId, $opId): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, RepairStatusEvent::query()->count());
            $this->assertSame(1, CounterOperation::query()->count());
            $this->assertSame(1, Customer::query()->count());
            $this->assertSame(1, Device::query()->count());

            $repair = Repair::query()->whereKey($repairId)->sole();
            $receipt = CounterOperation::query()->where('op_id', $opId)->sole();

            $this->assertSame('received', $repair->status_key);
            $this->assertSame('RS-000001', $repair->reference);
            $this->assertSame($repairId, $receipt->repair_id);
        });
    }

    public function test_exact_replay_returns_the_same_receipt_without_duplicates(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $opId = Str::uuid7()->toString();
        $payload = $this->payload($opId);

        $first = $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $payload,
            ['Origin' => $this->origin()],
        )->assertOk();

        $second = $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $payload,
            ['Origin' => $this->origin()],
        )->assertOk();

        $this->assertSame($first->json(), $second->json());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, RepairStatusEvent::query()->count());
            $this->assertSame(1, CounterOperation::query()->count());
            $this->assertSame(1, Customer::query()->count());
            $this->assertSame(1, Device::query()->count());
        });
    }

    public function test_failed_intake_then_corrected_operation_succeeds(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $failed = $this->payload(Str::uuid7()->toString());
        $failed['data']['customer']['phone'] = null;
        $failed['data']['sms_opt_in'] = true;

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $failed,
            ['Origin' => $this->origin()],
        )
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['fields' => ['sms_opt_in']]]);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(0, Repair::query()->count());
            $this->assertSame(0, CounterOperation::query()->count());
            $this->assertSame(0, Customer::query()->count());
        });

        $corrected = $this->payload(Str::uuid7()->toString());
        $corrected['data']['sms_opt_in'] = false;

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $corrected,
            ['Origin' => $this->origin()],
        )->assertOk()->assertJsonPath('reference', 'RS-000001');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, CounterOperation::query()->count());
        });
    }

    public function test_failed_transaction_rolls_back_and_a_corrected_operation_succeeds(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $shop = $fixtures->shop('alpha');
        $main = $fixtures->branch('alpha_main');
        $repairId = Str::uuid7()->toString();

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $this->payload(Str::uuid7()->toString(), $repairId),
            ['Origin' => $this->origin()],
        )->assertOk()->assertJsonPath('reference', 'RS-000001');

        $failing = $this->payload(Str::uuid7()->toString(), $repairId);
        $failing['data']['customer']['name'] = 'Rollback Command Customer';

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $failing,
            ['Origin' => $this->origin()],
        )->assertStatus(500)->assertJsonPath('error.code', 'SERVER_ERROR');

        app(TenantContext::class)->run($shop->id, function () use ($main): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, CounterOperation::query()->count());
            $this->assertSame(0, Customer::query()->where('name', 'Rollback Command Customer')->count());
            $this->assertSame(2, (int) Branch::query()->whereKey($main->id)->value('next_display_number'));
        });

        $corrected = $this->payload(Str::uuid7()->toString());
        $corrected['data']['customer']['name'] = 'Corrected Command Customer';

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $corrected,
            ['Origin' => $this->origin()],
        )->assertOk()->assertJsonPath('reference', 'RS-000002');

        app(TenantContext::class)->run($shop->id, function (): void {
            $this->assertSame(2, Repair::query()->count());
            $this->assertSame(2, CounterOperation::query()->count());
            $this->assertSame(1, Customer::query()->where('name', 'Corrected Command Customer')->count());
        });
    }

    public function test_changed_payload_with_same_operation_id_returns_409_and_keeps_original(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $opId = Str::uuid7()->toString();
        $payload = $this->payload($opId);

        $first = $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $payload,
            ['Origin' => $this->origin()],
        )->assertOk();

        $changed = $payload;
        $changed['data']['complaint'] = 'Cracked screen';

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $changed,
            ['Origin' => $this->origin()],
        )
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'OP_ID_REUSED');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($first, $opId): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, CounterOperation::query()->count());

            $receipt = CounterOperation::query()->where('op_id', $opId)->sole();

            $this->assertSame($first->json('repair_id'), $receipt->result['repair_id']);
            $this->assertSame($first->json('reference'), $receipt->result['reference']);
        });
    }

    public function test_unknown_authority_and_malformed_command_fields_are_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $payload = $this->payload(Str::uuid7()->toString());

        foreach ([
            ['shop_id' => $fixtures->shop('alpha')->id],
            ['branch_id' => $fixtures->branch('alpha_main')->id],
            ['actor_user_id' => $owner->id],
            ['unknown' => true],
            ['data' => array_replace_recursive($payload['data'], ['authority' => 'client'])],
        ] as $override) {
            $this->actingAs($owner)->postJson(
                $this->commandUrl($fixtures),
                array_replace_recursive($payload, $override),
                ['Origin' => $this->origin()],
            )
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'VALIDATION_FAILED');
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(0, Repair::query()->count());
            $this->assertSame(0, CounterOperation::query()->count());
        });
    }

    public function test_invalid_json_returns_400(): void
    {
        $fixtures = TenantFixtures::create();

        $response = $this->actingAs($fixtures->user('alpha_owner'))
            ->call(
                'POST',
                $this->commandUrl($fixtures),
                [],
                [],
                [],
                [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_ORIGIN' => $this->origin(),
                    'CONTENT_TYPE' => 'application/json',
                ],
                '{"op_id":',
            );

        $response
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'INVALID_JSON');
    }

    public function test_cross_shop_branch_and_un_granted_branch_are_denied(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $payload = $this->payload(Str::uuid7()->toString());

        $this->actingAs($owner)->postJson(
            '/api/counter/v1/shops/alpha-repairs/branches/'.$fixtures->branch('beta_main')->id.'/commands',
            $payload,
            ['Origin' => $this->origin()],
        )
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->actingAs($desk)->postJson(
            '/api/counter/v1/shops/alpha-repairs/branches/'.$fixtures->branch('alpha_annex')->id.'/commands',
            $payload,
            ['Origin' => $this->origin()],
        )
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(0, Repair::query()->count());
            $this->assertSame(0, CounterOperation::query()->count());
        });
    }

    public function test_suspended_shop_commands_are_not_found(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        app(ShopLifecycle::class)->suspend($fixtures->shop('alpha'), $fixtures->user('platform_admin'));

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            $this->payload(Str::uuid7()->toString()),
            ['Origin' => $this->origin()],
        )
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_set_status_returns_not_implemented_until_f05_05(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'))->postJson(
            $this->commandUrl($fixtures),
            [
                'op_id' => Str::uuid7()->toString(),
                'type' => 'set_status',
                'repair_id' => Str::uuid7()->toString(),
                'expected_version' => 1,
                'data' => ['status' => 'diagnosing'],
            ],
            ['Origin' => $this->origin()],
        )
            ->assertStatus(501)
            ->assertJsonPath('error.code', 'NOT_IMPLEMENTED');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $opId, ?string $repairId = null): array
    {
        return [
            'op_id' => $opId,
            'type' => 'intake',
            'repair_id' => $repairId ?? Str::uuid7()->toString(),
            'expected_version' => null,
            'data' => [
                'customer' => [
                    'name' => 'Counter Customer',
                    'phone' => '0240000001',
                ],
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
