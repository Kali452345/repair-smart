<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\Shop;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\RepairStatusTransitions;
use App\Repairs\RepairVersionConflictException;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class RepairStatusTransitionTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('allowedTransitions')]
    public function test_every_allowed_transition_increments_version_and_snapshots_label(string $from, string $to): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');
        $repair = $this->createRepairInStatus($alpha, $branch, $from);

        $result = app(ChangeRepairStatus::class)->handle($repair, $to, 1, $owner);

        $this->assertSame(2, $result->repair->version);
        $this->assertSame($to, $result->repair->status_key);
        $this->assertSame(2, $result->event->repair_version);
        $this->assertSame($from, $result->event->from_status);
        $this->assertSame($to, $result->event->to_status);

        $expectedLabel = app(TenantContext::class)->run(
            $alpha->id,
            fn () => RepairStatus::query()
                ->where('shop_id', $alpha->id)
                ->where('key', $to)
                ->value('public_label'),
        );

        $this->assertSame($expectedLabel, $result->event->public_label);

        app(TenantContext::class)->run($alpha->id, function () use ($repair): void {
            $this->assertSame(2, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
        });
    }

    public function test_invalid_transitions_leave_the_repair_unchanged(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');

        foreach ([
            ['received', 'ready'],
            ['received', 'collected'],
            ['collected', 'received'],
            ['ready', 'testing'],
        ] as $index => [$from, $to]) {
            $repair = $this->createRepairInStatus($alpha, $branch, $from, 1, $index + 1);

            try {
                app(ChangeRepairStatus::class)->handle($repair, $to, 1, $owner);
                $this->fail("Expected {$from} -> {$to} to fail.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }

            app(TenantContext::class)->run($alpha->id, function () use ($repair, $from): void {
                $fresh = Repair::query()->whereKey($repair->id)->sole();
                $this->assertSame($from, $fresh->status_key);
                $this->assertSame(1, $fresh->version);
                $this->assertSame(1, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
            });
        }
    }

    public function test_same_status_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $repair = $this->createRepairInStatus($alpha, $fixtures->branch('alpha_main'), 'received');

        try {
            app(ChangeRepairStatus::class)->handle($repair, 'received', 1, $fixtures->user('alpha_owner'));
            $this->fail('Expected the same-status write to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
    }

    public function test_collected_is_terminal(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $repair = $this->createRepairInStatus($alpha, $fixtures->branch('alpha_main'), 'collected');

        try {
            app(ChangeRepairStatus::class)->handle($repair, 'received', 1, $fixtures->user('alpha_owner'));
            $this->fail('Expected the terminal status to reject further changes.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
    }

    public function test_stale_version_raises_conflict_without_writing(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $repair = $this->createRepairInStatus($alpha, $branch, 'received', 2);

        try {
            app(ChangeRepairStatus::class)->handle($repair, 'diagnosing', 1, $fixtures->user('alpha_owner'));
            $this->fail('Expected the stale version to conflict.');
        } catch (RepairVersionConflictException $exception) {
            $this->assertSame(2, $exception->currentVersion);
            $this->assertSame('received', $exception->currentStatus);
        }

        app(TenantContext::class)->run($alpha->id, function () use ($repair): void {
            $fresh = Repair::query()->whereKey($repair->id)->sole();
            $this->assertSame('received', $fresh->status_key);
            $this->assertSame(2, $fresh->version);
            $this->assertSame(1, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
        });
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function allowedTransitions(): array
    {
        $cases = [];

        foreach (RepairStatusTransitions::ALLOWED as $from => $targets) {
            foreach ($targets as $to) {
                $cases["{$from} -> {$to}"] = [$from, $to];
            }
        }

        return $cases;
    }

    private function createRepairInStatus(
        Shop $shop,
        Branch $branch,
        string $statusKey,
        int $version = 1,
        int $displayNumber = 1,
    ): Repair {
        return app(TenantContext::class)->run($shop->id, function () use ($shop, $branch, $statusKey, $version, $displayNumber): Repair {
            $customer = Customer::factory()->create(['shop_id' => $shop->id, 'name' => 'Status Customer']);
            $device = Device::factory()->forCustomer($customer)->create();
            $status = RepairStatus::query()
                ->where('shop_id', $shop->id)
                ->where('key', $statusKey)
                ->sole();

            $repair = Repair::create([
                'shop_id' => $shop->id,
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'device_id' => $device->id,
                'display_number' => $displayNumber,
                'status_key' => $statusKey,
                'version' => $version,
                'complaint' => 'Status test',
                'condition_note' => null,
                'sms_opt_in' => false,
                'sms_recipient_phone' => null,
            ]);

            RepairStatusEvent::create([
                'shop_id' => $shop->id,
                'branch_id' => $branch->id,
                'repair_id' => $repair->id,
                'repair_version' => 1,
                'from_status' => null,
                'to_status' => $statusKey,
                'public_label' => $status->public_label,
            ]);

            return $repair;
        });
    }
}
