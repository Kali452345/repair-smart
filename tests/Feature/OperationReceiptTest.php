<?php

namespace Tests\Feature;

use App\Counter\CommandDigest;
use App\Counter\OperationIdReusedException;
use App\Counter\OperationReceipts;
use App\Models\CounterOperation;
use App\Models\ShopMembership;
use App\Models\User;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class OperationReceiptTest extends TestCase
{
    use DatabaseTransactions;

    public function test_equivalent_property_ordering_produces_the_same_digest(): void
    {
        $commandA = [
            'type' => 'set_status',
            'op_id' => 'synthetic-op',
            'data' => ['status' => 'in_progress', 'expected_version' => 2],
        ];
        $commandB = [
            'data' => ['expected_version' => 2, 'status' => 'in_progress'],
            'op_id' => 'synthetic-op',
            'type' => 'set_status',
        ];

        $digestA = CommandDigest::make('shop', 'branch', 7, 'set_status', $commandA);
        $digestB = CommandDigest::make('shop', 'branch', 7, 'set_status', $commandB);

        $this->assertSame($digestA, $digestB);
        $this->assertNotSame(
            $digestA,
            CommandDigest::make('shop', 'branch', 7, 'set_status', array_replace_recursive($commandB, [
                'data' => ['status' => 'ready'],
            ])),
        );
        $this->assertNotSame($digestA, CommandDigest::make('shop', 'branch', 8, 'set_status', $commandA));
        $this->assertNotSame($digestA, CommandDigest::make('shop', 'other-branch', 7, 'set_status', $commandA));
        $this->assertNotSame($digestA, CommandDigest::make('shop', 'branch', 7, 'intake', $commandA));
    }

    public function test_list_order_is_preserved_in_the_digest(): void
    {
        $first = CommandDigest::make('shop', 'branch', 1, 'intake', ['items' => ['a', 'b']]);
        $second = CommandDigest::make('shop', 'branch', 1, 'intake', ['items' => ['b', 'a']]);

        $this->assertNotSame($first, $second);
    }

    public function test_exact_replay_returns_the_original_receipt_and_projection(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $opId = Str::uuid7()->toString();
        $command = ['op_id' => $opId, 'type' => 'intake', 'data' => ['complaint' => 'Will not charge']];
        $result = [
            'op_id' => $opId,
            'repair_id' => Str::uuid7()->toString(),
            'version' => 1,
            'reference' => 'RS-000001',
            'accepted_at' => now()->toIso8601String(),
        ];

        $recorded = $receipts->record($owner, $shop, $branch, $opId, 'intake', $command, $result);
        $resolved = $receipts->resolve($owner, $shop, $branch, $opId, 'intake', $command);

        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->is($recorded));
        $this->assertSame(CommandDigest::canonicalize($result), $resolved->result);
        $this->assertSame($recorded->command_digest, $resolved->command_digest);
        $this->assertSame($owner->id, $resolved->actor_user_id);
    }

    public function test_changed_payload_with_same_operation_id_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $opId = Str::uuid7()->toString();
        $command = ['op_id' => $opId, 'type' => 'intake', 'data' => ['complaint' => 'Will not charge']];
        $result = ['op_id' => $opId, 'repair_id' => Str::uuid7()->toString(), 'version' => 1, 'reference' => 'RS-000001'];

        $recorded = $receipts->record($owner, $shop, $branch, $opId, 'intake', $command, $result);

        try {
            $receipts->resolve($owner, $shop, $branch, $opId, 'intake', array_replace_recursive($command, [
                'data' => ['complaint' => 'Cracked screen'],
            ]));
            $this->fail('Expected the changed payload to be rejected.');
        } catch (OperationIdReusedException $exception) {
            $this->assertTrue($exception->receipt->is($recorded));
        }

        app(TenantContext::class)->run($shop->id, function () use ($recorded, $result): void {
            $recorded->refresh();
            $this->assertSame(CommandDigest::canonicalize($result), $recorded->result);
        });
    }

    public function test_changed_actor_with_same_operation_id_is_rejected_but_authorized_actor_checks_first(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $secondOwner = User::factory()->create(['email' => 'second.owner.receipt@example.test']);
        ShopMembership::factory()->owner()->create([
            'shop_id' => $fixtures->shop('alpha')->id,
            'user_id' => $secondOwner->id,
        ]);
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $opId = Str::uuid7()->toString();
        $command = ['op_id' => $opId, 'type' => 'intake', 'data' => ['complaint' => 'Will not charge']];
        $result = ['op_id' => $opId, 'repair_id' => Str::uuid7()->toString(), 'version' => 1, 'reference' => 'RS-000001'];

        $recorded = $receipts->record($owner, $shop, $branch, $opId, 'intake', $command, $result);

        try {
            $receipts->resolve($secondOwner, $shop, $branch, $opId, 'intake', $command);
            $this->fail('Expected the actor change to be rejected.');
        } catch (OperationIdReusedException $exception) {
            $this->assertTrue($exception->receipt->is($recorded));
        }
    }

    public function test_changed_branch_with_same_operation_id_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $opId = Str::uuid7()->toString();
        $command = ['op_id' => $opId, 'type' => 'intake', 'data' => ['complaint' => 'Will not charge']];
        $result = ['op_id' => $opId, 'repair_id' => Str::uuid7()->toString(), 'version' => 1, 'reference' => 'RS-000001'];

        $recorded = $receipts->record($owner, $shop, $branch, $opId, 'intake', $command, $result);

        try {
            $receipts->resolve($owner, $shop, $fixtures->branch('alpha_annex'), $opId, 'intake', $command);
            $this->fail('Expected the branch change to be rejected.');
        } catch (OperationIdReusedException $exception) {
            $this->assertTrue($exception->receipt->is($recorded));
        }
    }

    public function test_receipts_are_tenant_scoped_and_immutable(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $opId = Str::uuid7()->toString();
        $received = $receipts->record(
            $owner,
            $shop,
            $branch,
            $opId,
            'intake',
            ['op_id' => $opId, 'type' => 'intake'],
            ['op_id' => $opId, 'version' => 1],
        );

        $this->assertSame(0, CounterOperation::query()->count());

        app(TenantContext::class)->run($shop->id, function () use ($received): void {
            $this->assertSame(1, CounterOperation::query()->count());

            try {
                $received->update(['result' => ['op_id' => 'changed']]);
                $this->fail('Expected receipt updates to be rejected.');
            } catch (LogicException $exception) {
                $this->assertSame('Operation receipts are immutable.', $exception->getMessage());
            }

            try {
                $received->delete();
                $this->fail('Expected receipt deletion to be rejected.');
            } catch (LogicException $exception) {
                $this->assertSame('Operation receipts are immutable.', $exception->getMessage());
            }

            $this->assertSame(['op_id' => $received->op_id, 'version' => 1], $received->fresh()->result);
        });
    }

    public function test_shop_scope_enforces_one_receipt_per_operation_id_across_branches(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $shop = $fixtures->shop('alpha');
        $opId = Str::uuid7()->toString();

        $receipts->record(
            $owner,
            $shop,
            $fixtures->branch('alpha_main'),
            $opId,
            'intake',
            ['op_id' => $opId, 'type' => 'intake'],
            ['op_id' => $opId, 'version' => 1],
        );

        app(TenantContext::class)->run($shop->id, function () use ($shop, $fixtures, $owner, $opId): void {
            try {
                DB::transaction(fn () => CounterOperation::create([
                    'shop_id' => $shop->id,
                    'branch_id' => $fixtures->branch('alpha_annex')->id,
                    'op_id' => $opId,
                    'actor_user_id' => $owner->id,
                    'command_type' => 'intake',
                    'command_digest' => str_repeat('a', 64),
                    'result' => ['op_id' => $opId],
                    'accepted_at' => now(),
                ]));
                $this->fail('Expected the shop-scoped operation ID to be unique.');
            } catch (QueryException $exception) {
                $this->assertSame('23505', (string) $exception->getCode());
            }
        });
    }

    public function test_replay_rechecks_live_authorization_before_returning_a_receipt(): void
    {
        $fixtures = TenantFixtures::create();
        $receipts = app(OperationReceipts::class);
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $opId = Str::uuid7()->toString();
        $command = ['op_id' => $opId, 'type' => 'intake'];

        $receipts->record($desk, $shop, $branch, $opId, 'intake', $command, ['op_id' => $opId]);

        app(ShopLifecycle::class)->suspend($shop, $owner);

        try {
            $receipts->resolve($desk, $shop, $branch, $opId, 'intake', $command);
            $this->fail('Expected a suspended shop to deny the replay.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }
}
