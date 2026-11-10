<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\CounterOperation;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class CounterStatusCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_status_command_updates_version_and_returns_receipt(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);
        $opId = Str::uuid7()->toString();

        $response = $this->postStatus($fixtures, $owner, $opId, $repair['repair_id'], 1, 'diagnosing');

        $response
            ->assertOk()
            ->assertJsonPath('op_id', $opId)
            ->assertJsonPath('repair_id', $repair['repair_id'])
            ->assertJsonPath('version', 2)
            ->assertJsonPath('reference', $repair['reference'])
            ->assertJsonStructure(['op_id', 'repair_id', 'version', 'reference', 'accepted_at']);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair, $opId): void {
            $record = Repair::query()->whereKey($repair['repair_id'])->sole();

            $this->assertSame('diagnosing', $record->status_key);
            $this->assertSame(2, $record->version);
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $record->id)->count());
            $this->assertSame(2, CounterOperation::query()->count());
            $this->assertSame(1, CounterOperation::query()->where('op_id', $opId)->count());
        });

        $this->assertSame(1, AuditEvent::query()->where('action', 'repair.status_changed')->count());
    }

    public function test_exact_status_replay_returns_the_original_receipt_without_duplicates(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);
        $opId = Str::uuid7()->toString();

        $first = $this->postStatus($fixtures, $owner, $opId, $repair['repair_id'], 1, 'diagnosing')->assertOk();
        $second = $this->postStatus($fixtures, $owner, $opId, $repair['repair_id'], 1, 'diagnosing')->assertOk();

        $this->assertSame($first->json(), $second->json());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $record = Repair::query()->whereKey($repair['repair_id'])->sole();

            $this->assertSame(2, $record->version);
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $record->id)->count());
            $this->assertSame(2, CounterOperation::query()->count());
        });
    }

    public function test_exact_replay_returns_receipt_before_later_mutable_state_is_checked(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);
        $firstOp = Str::uuid7()->toString();

        $first = $this->postStatus($fixtures, $owner, $firstOp, $repair['repair_id'], 1, 'diagnosing')->assertOk();

        $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 2, 'in_progress')
            ->assertOk()
            ->assertJsonPath('version', 3);

        $replay = $this->postStatus($fixtures, $owner, $firstOp, $repair['repair_id'], 1, 'diagnosing')->assertOk();

        $this->assertSame($first->json(), $replay->json());
        $this->assertSame(2, $replay->json('version'));

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $this->assertSame(3, Repair::query()->whereKey($repair['repair_id'])->value('version'));
            $this->assertSame(3, RepairStatusEvent::query()->where('repair_id', $repair['repair_id'])->count());
            $this->assertSame(3, CounterOperation::query()->count());
        });
    }

    public function test_stale_version_returns_409_with_current_version_and_status(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);
        $firstOp = Str::uuid7()->toString();

        $this->postStatus($fixtures, $owner, $firstOp, $repair['repair_id'], 1, 'diagnosing')->assertOk();

        $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 1, 'in_progress')
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'VERSION_CONFLICT')
            ->assertJsonPath('error.details.current_version', 2)
            ->assertJsonPath('error.details.current_status', 'diagnosing');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $this->assertSame('diagnosing', Repair::query()->whereKey($repair['repair_id'])->value('status_key'));
            $this->assertSame(2, CounterOperation::query()->count());
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $repair['repair_id'])->count());
        });
    }

    public function test_same_expected_version_produces_one_success_and_one_conflict(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);

        $first = $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 1, 'diagnosing');
        $second = $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 1, 'in_progress');

        $this->assertSame(200, $first->status());
        $this->assertSame(409, $second->status());
        $this->assertSame('VERSION_CONFLICT', $second->json('error.code'));

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $this->assertSame('diagnosing', Repair::query()->whereKey($repair['repair_id'])->value('status_key'));
            $this->assertSame(2, CounterOperation::query()->count());
        });
    }

    public function test_changed_status_payload_with_same_operation_id_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);
        $opId = Str::uuid7()->toString();

        $original = $this->postStatus($fixtures, $owner, $opId, $repair['repair_id'], 1, 'diagnosing')->assertOk();

        $this->postStatus($fixtures, $owner, $opId, $repair['repair_id'], 1, 'in_progress')
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'OP_ID_REUSED');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair, $opId, $original): void {
            $this->assertSame('diagnosing', Repair::query()->whereKey($repair['repair_id'])->value('status_key'));

            $receipt = CounterOperation::query()->where('op_id', $opId)->sole();

            $this->assertSame($original->json('version'), $receipt->result['version']);
        });
    }

    public function test_invalid_transition_unknown_status_and_missing_version_are_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);

        $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 1, 'ready')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');

        $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 1, 'unknown_status')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');

        $this->actingAs($owner)->postJson(
            $this->commandUrl($fixtures),
            [
                'op_id' => Str::uuid7()->toString(),
                'type' => 'set_status',
                'repair_id' => $repair['repair_id'],
                'data' => ['status' => 'diagnosing'],
            ],
            ['Origin' => $this->origin()],
        )
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $this->assertSame(1, Repair::query()->whereKey($repair['repair_id'])->value('version'));
            $this->assertSame(1, CounterOperation::query()->count());
        });
    }

    public function test_cross_branch_status_command_returns_404(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->intake($fixtures, $owner);

        $this->postStatus($fixtures, $owner, Str::uuid7()->toString(), $repair['repair_id'], 1, 'diagnosing', 'alpha_annex')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $this->assertSame('received', Repair::query()->whereKey($repair['repair_id'])->value('status_key'));
            $this->assertSame(1, CounterOperation::query()->count());
        });
    }

    /**
     * @return array{repair_id: string, reference: string}
     */
    private function intake(TenantFixtureSet $fixtures, User $actor, string $customerName = 'Status Customer'): array
    {
        $opId = Str::uuid7()->toString();
        $repairId = Str::uuid7()->toString();

        $response = $this->actingAs($actor)->postJson(
            $this->commandUrl($fixtures),
            [
                'op_id' => $opId,
                'type' => 'intake',
                'repair_id' => $repairId,
                'expected_version' => null,
                'data' => [
                    'customer' => [
                        'name' => $customerName,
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
            ],
            ['Origin' => $this->origin()],
        )->assertOk();

        return [
            'repair_id' => $response->json('repair_id'),
            'reference' => $response->json('reference'),
        ];
    }

    private function postStatus(
        TenantFixtureSet $fixtures,
        User $actor,
        string $opId,
        string $repairId,
        int $expectedVersion,
        string $status,
        string $branchKey = 'alpha_main',
    ): TestResponse {
        return $this->actingAs($actor)->postJson(
            $this->commandUrl($fixtures, $branchKey),
            [
                'op_id' => $opId,
                'type' => 'set_status',
                'repair_id' => $repairId,
                'expected_version' => $expectedVersion,
                'data' => ['status' => $status],
            ],
            ['Origin' => $this->origin()],
        );
    }

    private function commandUrl(TenantFixtureSet $fixtures, string $branchKey = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch($branchKey)->id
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
