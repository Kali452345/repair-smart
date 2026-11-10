<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\Shop;
use App\Models\User;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Repairs\RepairLookup;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class RepairAtomicityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_historical_public_labels_are_not_rewritten_by_later_settings_changes(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $result = $this->createRepair($alpha, $fixtures->branch('alpha_main'), $owner);

        $changed = app(ChangeRepairStatus::class)->handle($result->repair, 'diagnosing', 1, $owner);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            RepairStatus::query()
                ->where('shop_id', $alpha->id)
                ->where('key', 'received')
                ->update(['public_label' => 'Changed Received']);
            RepairStatus::query()
                ->where('shop_id', $alpha->id)
                ->where('key', 'diagnosing')
                ->update(['public_label' => 'Changed Diagnosis']);
        });

        app(TenantContext::class)->run($alpha->id, function () use ($result): void {
            $initial = RepairStatusEvent::query()
                ->where('repair_id', $result->repair->id)
                ->where('repair_version', 1)
                ->sole();
            $latest = RepairStatusEvent::query()
                ->where('repair_id', $result->repair->id)
                ->where('repair_version', 2)
                ->sole();

            $this->assertSame('Received', $initial->public_label);
            $this->assertSame('Under Diagnosis', $latest->public_label);
        });

        $this->assertSame(2, $changed->event->repair_version);
    }

    public function test_failed_history_write_rolls_back_status_version_and_audit(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $result = $this->createRepair($alpha, $fixtures->branch('alpha_main'), $owner);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $result): void {
            RepairStatusEvent::create([
                'shop_id' => $alpha->id,
                'branch_id' => $result->repair->branch_id,
                'repair_id' => $result->repair->id,
                'repair_version' => 2,
                'from_status' => 'received',
                'to_status' => 'diagnosing',
                'public_label' => 'Conflicting history row',
            ]);
        });

        try {
            app(ChangeRepairStatus::class)->handle($result->repair, 'diagnosing', 1, $owner);
            $this->fail('Expected the duplicate event version to fail.');
        } catch (QueryException $exception) {
            $this->assertSame('23505', (string) $exception->getCode());
        }

        app(TenantContext::class)->run($alpha->id, function () use ($result): void {
            $repair = Repair::query()->whereKey($result->repair->id)->sole();

            $this->assertSame('received', $repair->status_key);
            $this->assertSame(1, $repair->version);
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
        });

        $this->assertSame(0, AuditEvent::query()->where('action', 'repair.status_changed')->count());
    }

    public function test_server_side_intake_transition_lookup_and_cross_scope_denial(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');
        $main = $fixtures->branch('alpha_main');
        $annex = $fixtures->branch('alpha_annex');
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $betaOwner = $fixtures->user('beta_owner');

        $result = $this->createRepair($alpha, $main, $owner);
        app(ChangeRepairStatus::class)->handle($result->repair, 'diagnosing', 1, $owner);

        $lookup = app(RepairLookup::class);
        $found = $lookup->repairs($desk, $alpha, $main, $result->repair->reference);

        $this->assertCount(1, $found);
        $this->assertSame('diagnosing', $found[0]['status_key']);
        $this->assertSame(2, $found[0]['version']);

        foreach ([
            fn () => $lookup->repairs($desk, $alpha, $annex, $result->repair->reference),
            fn () => $lookup->repairs($betaOwner, $alpha, $main, $result->repair->reference),
            fn () => $lookup->customers($betaOwner, $alpha, $main, 'Repair Customer'),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Expected the cross-scope lookup to be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        app(TenantContext::class)->run($alpha->id, function () use ($result): void {
            $repair = Repair::query()->whereKey($result->repair->id)->sole();
            $this->assertSame('diagnosing', $repair->status_key);
            $this->assertSame(2, $repair->version);
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
        });

        $this->assertSame(1, AuditEvent::query()->where('action', 'repair.intake')->count());
        $this->assertSame(1, AuditEvent::query()->where('action', 'repair.status_changed')->count());
    }

    private function createRepair(Shop $shop, Branch $branch, User $actor): RepairIntakeResult
    {
        $intake = app(IntakeValidator::class)->validate($shop, $branch, [
            'customer' => ['name' => 'Repair Customer', 'phone' => '0240000001'],
            'device' => [
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Demo 1',
                'lock_state' => 'unknown',
            ],
            'complaint' => 'Will not charge',
            'condition_note' => null,
            'sms_opt_in' => false,
        ], $actor);

        return app(CreateRepair::class)->handle($intake, $actor);
    }
}
