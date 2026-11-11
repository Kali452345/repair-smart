<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairTrackingToken;
use App\Models\SmsOutboxMessage;
use App\Models\User;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairVersionConflictException;
use App\Sms\SmsDeliveryService;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenManager;
use App\Tracking\TrackingTokens;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class RaceAndFailureTest extends TestCase
{
    private string $shopId;

    private string $branchId;

    private int $userId;

    private string $repairId;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        config([
            'database.connections.pgsql_concurrent' => config('database.connections.pgsql'),
        ]);
        DB::purge('pgsql_concurrent');

        $this->shopId = Str::uuid7()->toString();
        $this->branchId = Str::uuid7()->toString();
        $this->repairId = Str::uuid7()->toString();
        $customerId = Str::uuid7()->toString();
        $deviceId = Str::uuid7()->toString();
        $receivedStatusId = Str::uuid7()->toString();
        $inProgressStatusId = Str::uuid7()->toString();

        $migrator = $this->migrator();
        $now = now();

        $migrator->table('shops')->insert([
            'id' => $this->shopId,
            'slug' => 'race-shop-'.Str::lower(Str::random(8)),
            'name' => 'Race Shop',
            'enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Forced RLS also applies to the migrator role; seed inside the shop context.
        $migrator->selectOne("select set_config('app.shop_id', ?, false)", [$this->shopId]);

        $migrator->table('branches')->insert([
            'id' => $this->branchId,
            'shop_id' => $this->shopId,
            'name' => 'Race Main',
            'active' => true,
            'next_display_number' => 2,
            'change_cursor' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            [$receivedStatusId, 'received', 'Received', 'Received', 1],
            [$inProgressStatusId, 'in_progress', 'In Progress', 'In Progress', 2],
        ] as [$id, $key, $staffLabel, $publicLabel, $sortOrder]) {
            $migrator->table('repair_statuses')->insert([
                'id' => $id,
                'shop_id' => $this->shopId,
                'key' => $key,
                'staff_label' => $staffLabel,
                'public_label' => $publicLabel,
                'sort_order' => $sortOrder,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->userId = (int) $migrator->table('users')->insertGetId([
            'name' => 'Race Owner',
            'email' => 'race-owner-'.Str::lower(Str::random(8)).'@example.test',
            'email_verified_at' => $now,
            'password' => Hash::make('race-password-123'),
            'enabled' => true,
            'is_platform_admin' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migrator->table('shop_memberships')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $this->shopId,
            'user_id' => $this->userId,
            'role' => 'owner',
            'enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migrator->table('customers')->insert([
            'id' => $customerId,
            'shop_id' => $this->shopId,
            'name' => 'Race Customer',
            'phone' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migrator->table('devices')->insert([
            'id' => $deviceId,
            'shop_id' => $this->shopId,
            'customer_id' => $customerId,
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Race Demo',
            'lock_state' => 'unknown',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migrator->table('repairs')->insert([
            'id' => $this->repairId,
            'shop_id' => $this->shopId,
            'branch_id' => $this->branchId,
            'customer_id' => $customerId,
            'device_id' => $deviceId,
            'display_number' => 1,
            'status_key' => 'received',
            'version' => 1,
            'complaint' => 'Race fixture',
            'condition_note' => null,
            'sms_opt_in' => false,
            'sms_recipient_phone' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migrator->table('repair_status_events')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $this->shopId,
            'branch_id' => $this->branchId,
            'repair_id' => $this->repairId,
            'repair_version' => 1,
            'from_status' => null,
            'to_status' => 'received',
            'public_label' => 'Received',
            'actor_user_id' => $this->userId,
            'created_at' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        foreach (['pgsql', 'pgsql_concurrent'] as $connectionName) {
            $connection = DB::connection($connectionName);

            while ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }

        DB::purge('pgsql_concurrent');

        $migrator = $this->migrator();
        $migrator->selectOne("select set_config('app.shop_id', ?, false)", [$this->shopId]);

        foreach ([
            'audit_events',
            'counter_operations',
            'repair_changes',
            'sms_outbox',
            'repair_tracking_tokens',
            'repair_status_events',
            'repairs',
            'devices',
            'customers',
            'shop_settings',
            'repair_statuses',
            'membership_branch_grants',
            'shop_memberships',
            'branches',
        ] as $table) {
            $migrator->table($table)->where('shop_id', $this->shopId)->delete();
        }

        $migrator->table('shops')->where('id', $this->shopId)->delete();
        $migrator->table('users')->where('id', $this->userId)->delete();
        $migrator->selectOne("select set_config('app.shop_id', '', false)");

        parent::tearDown();
    }

    public function test_duplicate_operation_id_has_one_receipt(): void
    {
        $opId = Str::uuid7()->toString();
        $this->migrator()->table('counter_operations')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $this->shopId,
            'branch_id' => $this->branchId,
            'op_id' => $opId,
            'actor_user_id' => $this->userId,
            'command_type' => 'intake',
            'command_digest' => hash('sha256', 'duplicate-op'),
            'repair_id' => $this->repairId,
            'result' => json_encode(['version' => 1], JSON_THROW_ON_ERROR),
            'accepted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        [$first, $second] = $this->runtimeConnections();

        $this->assertSame(1, $this->migrator()->table('counter_operations')->where('shop_id', $this->shopId)->where('op_id', $opId)->count());

        $second->beginTransaction();
        $second->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);

        try {
            $second->table('counter_operations')->insert([
                'id' => Str::uuid7()->toString(),
                'shop_id' => $this->shopId,
                'branch_id' => $this->branchId,
                'op_id' => $opId,
                'actor_user_id' => $this->userId,
                'command_type' => 'intake',
                'command_digest' => hash('sha256', 'duplicate-op'),
                'repair_id' => $this->repairId,
                'result' => json_encode(['version' => 1], JSON_THROW_ON_ERROR),
                'accepted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->fail('Expected the second receipt with the same op_id to fail.');
        } catch (QueryException $exception) {
            $this->assertSame('23505', (string) $exception->getCode());
        } finally {
            $second->rollBack();
        }

        $this->assertSame(1, $this->migrator()->table('counter_operations')->where('shop_id', $this->shopId)->where('op_id', $opId)->count());
    }

    public function test_branch_lock_serializes_display_number_allocation_and_retry(): void
    {
        [$first, $second] = $this->runtimeConnections();

        $first->beginTransaction();
        $first->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $locked = $first->table('branches')->where('id', $this->branchId)->lockForUpdate()->first();

        $this->assertSame(2, (int) $locked->next_display_number);

        $second->beginTransaction();
        $second->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $second->statement("set local lock_timeout = '250ms'");

        try {
            $second->table('branches')->where('id', $this->branchId)->lockForUpdate()->first();
            $this->fail('Expected the second connection to wait on the branch lock.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        }

        $second->rollBack();

        $first->table('branches')->where('id', $this->branchId)->update(['next_display_number' => 3]);
        $first->commit();

        $second->beginTransaction();
        $second->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $next = $second->table('branches')->where('id', $this->branchId)->lockForUpdate()->first();

        $this->assertSame(3, (int) $next->next_display_number);
        $second->table('branches')->where('id', $this->branchId)->update(['next_display_number' => 4]);
        $second->commit();

        $this->assertSame(4, (int) $this->migrator()->table('branches')->where('id', $this->branchId)->value('next_display_number'));
    }

    public function test_same_repair_lock_blocks_second_writer_and_produces_version_conflict(): void
    {
        [$first, $second] = $this->runtimeConnections();

        $first->beginTransaction();
        $first->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $first->table('repairs')->where('id', $this->repairId)->lockForUpdate()->first();
        $first->table('repairs')->where('id', $this->repairId)->update([
            'status_key' => 'in_progress',
            'version' => 2,
            'updated_at' => now(),
        ]);

        $second->beginTransaction();
        $second->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $second->statement("set local lock_timeout = '250ms'");

        try {
            $second->table('repairs')->where('id', $this->repairId)->lockForUpdate()->first();
            $this->fail('Expected the second connection to wait on the repair lock.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        }

        $second->rollBack();
        $first->commit();

        $repair = app(TenantContext::class)->run(
            $this->shopId,
            fn (): Repair => Repair::query()->whereKey($this->repairId)->sole(),
        );

        try {
            app(ChangeRepairStatus::class)->handle(
                repair: $repair,
                newStatus: 'in_progress',
                expectedVersion: 1,
                actor: $this->owner(),
            );
            $this->fail('Expected the stale expected version to conflict.');
        } catch (RepairVersionConflictException $exception) {
            $this->assertSame(2, $exception->currentVersion);
            $this->assertSame('in_progress', $exception->currentStatus);
        }

        $this->assertSame(1, $this->migrator()->table('repair_status_events')->where('shop_id', $this->shopId)->count());
        $this->assertSame(2, (int) $this->migrator()->table('repairs')->where('id', $this->repairId)->value('version'));
    }

    public function test_worker_claim_lock_has_one_active_lease(): void
    {
        $message = app(TenantContext::class)->run(
            $this->shopId,
            fn (): SmsOutboxMessage => SmsOutboxMessage::create([
                'shop_id' => $this->shopId,
                'branch_id' => $this->branchId,
                'repair_id' => $this->repairId,
                'repair_status_event_id' => null,
                'event_key' => 'intake',
                'event_type' => 'intake',
                'state' => 'pending',
                'attempts' => 0,
                'next_attempt_at' => now(),
                'recipient' => '+233240000001',
                'payload' => [
                    'template_key' => 'intake',
                    'shop_name' => 'Race Shop',
                    'tracking_url' => 'https://example.test/s/race-shop/t/'.str_repeat('a', 32),
                ],
            ]),
        );

        [$first, $second] = $this->runtimeConnections();
        $ownerA = Str::uuid7()->toString();
        $ownerB = Str::uuid7()->toString();

        $first->beginTransaction();
        $first->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $first->table('sms_outbox')->where('id', $message->id)->lockForUpdate()->first();
        $first->table('sms_outbox')->where('id', $message->id)->update([
            'state' => 'sending',
            'attempts' => 1,
            'send_lease_owner' => $ownerA,
            'send_lease_expires_at' => now()->addMinute(),
            'updated_at' => now(),
        ]);

        $second->beginTransaction();
        $second->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $second->statement("set local lock_timeout = '250ms'");

        try {
            $second->table('sms_outbox')->where('id', $message->id)->lockForUpdate()->first();
            $this->fail('Expected the second connection to wait on the outbox lock.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        }

        $second->rollBack();
        $first->commit();

        $this->assertNull(app(SmsDeliveryService::class)->claim($this->shopId, $message->id, $ownerB));

        $row = $this->migrator()->table('sms_outbox')->where('id', $message->id)->sole();

        $this->assertSame('sending', $row->state);
        $this->assertSame($ownerA, $row->send_lease_owner);
        $this->assertSame(1, (int) $row->attempts);
    }

    public function test_rotation_lock_serializes_and_leaves_one_current_token(): void
    {
        $initial = app(TenantContext::class)->run($this->shopId, function (): RepairTrackingToken {
            $token = TrackingTokens::generate();

            return RepairTrackingToken::create([
                'shop_id' => $this->shopId,
                'branch_id' => $this->branchId,
                'repair_id' => $this->repairId,
                'token_digest' => TrackingTokens::digest($token),
                'token_ciphertext' => Crypt::encryptString($token),
            ]);
        });

        [$first, $second] = $this->runtimeConnections();

        $first->beginTransaction();
        $first->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $first->table('repairs')->where('id', $this->repairId)->lockForUpdate()->first();
        $first->table('repair_tracking_tokens')->where('id', $initial->id)->update([
            'rotated_at' => now(),
            'updated_at' => now(),
        ]);
        $first->table('repair_tracking_tokens')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $this->shopId,
            'branch_id' => $this->branchId,
            'repair_id' => $this->repairId,
            'token_digest' => TrackingTokens::digest(TrackingTokens::generate()),
            'token_ciphertext' => Crypt::encryptString(TrackingTokens::generate()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $second->beginTransaction();
        $second->selectOne("select set_config('app.shop_id', ?, true)", [$this->shopId]);
        $second->statement("set local lock_timeout = '250ms'");

        try {
            $second->table('repairs')->where('id', $this->repairId)->lockForUpdate()->first();
            $this->fail('Expected the second rotation to wait on the repair lock.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        }

        $second->rollBack();
        $first->commit();

        $repair = app(TenantContext::class)->run(
            $this->shopId,
            fn (): Repair => Repair::query()->whereKey($this->repairId)->sole(),
        );

        app(TrackingTokenManager::class)->rotate($repair, $this->owner());

        $tokens = $this->migrator()->table('repair_tracking_tokens')->where('shop_id', $this->shopId)->get();

        $this->assertCount(3, $tokens);
        $this->assertSame(1, $tokens->filter(fn (object $token): bool => $token->rotated_at === null && $token->revoked_at === null)->count());
    }

    public function test_forced_repair_rollback_leaves_no_partial_side_effects(): void
    {
        $before = $this->counts();

        try {
            DB::transaction(function (): void {
                $actor = $this->owner();
                $intake = app(IntakeValidator::class)->validate(
                    shop: $actor->shopMemberships()->first()->shop,
                    branch: app(TenantContext::class)->run(
                        $this->shopId,
                        fn () => Branch::query()->whereKey($this->branchId)->sole(),
                    ),
                    input: [
                        'customer' => ['name' => 'Rollback Customer', 'phone' => '0240000001'],
                        'device' => [
                            'device_type' => 'phone',
                            'make' => 'Example',
                            'model' => 'Rollback Demo',
                            'lock_state' => 'unknown',
                        ],
                        'complaint' => 'Rollback complaint',
                        'condition_note' => null,
                        'sms_opt_in' => true,
                    ],
                    actor: $actor,
                );

                app(CreateRepair::class)->handle($intake, $actor);

                throw new RuntimeException('Forced rollback.');
            });
            $this->fail('Expected the forced rollback.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced rollback.', $exception->getMessage());
        }

        $this->assertSame($before, $this->counts());
    }

    private function runtimeConnections(): array
    {
        config([
            'database.connections.pgsql_concurrent' => config('database.connections.pgsql'),
        ]);
        DB::purge('pgsql_concurrent');

        return [DB::connection(), DB::connection('pgsql_concurrent')];
    }

    private function migrator(): Connection
    {
        return DB::connection('pgsql_migration');
    }

    private function owner(): User
    {
        return app(TenantContext::class)->run(
            $this->shopId,
            fn (): User => User::query()->whereKey($this->userId)->sole(),
        );
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        $counts = [];

        foreach (['repairs', 'repair_status_events', 'repair_changes', 'repair_tracking_tokens', 'sms_outbox', 'counter_operations', 'customers', 'devices'] as $table) {
            $counts[$table] = (int) $this->migrator()->table($table)->where('shop_id', $this->shopId)->count();
        }

        $counts['audit_events'] = (int) $this->migrator()->table('audit_events')->where('shop_id', $this->shopId)->count();

        return $counts;
    }
}
