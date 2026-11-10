<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\Shop;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class RepairSchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_repair_and_first_status_event_are_created_with_stable_references(): void
    {
        $fixtures = TenantFixtures::create();
        $data = $this->createRepair($fixtures->shop('alpha'), $fixtures->branch('alpha_main'));

        $this->assertSame('RS-000001', $data['repair']->reference);
        $this->assertSame(1, $data['repair']->version);
        $this->assertSame('received', $data['repair']->status_key);
        $this->assertSame('Received', $data['event']->public_label);
        $this->assertSame(1, $data['event']->repair_version);
        $this->assertSame(1, $data['branch']->next_display_number);
        $this->assertSame(0, $data['branch']->change_cursor);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($data): void {
            $repair = Repair::query()->whereKey($data['repair']->id)->sole();

            $this->assertTrue($repair->status->is($data['status']));
            $this->assertSame(1, $repair->statusEvents()->count());
        });
    }

    public function test_duplicate_branch_display_number_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $data = $this->createRepair($alpha, $branch);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $branch, $data): void {
            try {
                DB::transaction(fn () => $this->repairRecord($alpha, $branch, $data['customer'], $data['device'], $data['status'], 1));
                $this->fail('Expected the branch display number to be unique.');
            } catch (QueryException $exception) {
                $this->assertSame('23505', (string) $exception->getCode());
            }
        });
    }

    public function test_duplicate_repair_event_version_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $data = $this->createRepair($alpha, $fixtures->branch('alpha_main'));

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $data): void {
            try {
                DB::transaction(fn () => RepairStatusEvent::create([
                    'shop_id' => $alpha->id,
                    'branch_id' => $data['branch']->id,
                    'repair_id' => $data['repair']->id,
                    'repair_version' => 1,
                    'from_status' => null,
                    'to_status' => 'received',
                    'public_label' => 'Duplicate',
                ]));
                $this->fail('Expected the repair event version to be unique.');
            } catch (QueryException $exception) {
                $this->assertSame('23505', (string) $exception->getCode());
            }
        });
    }

    public function test_repair_cannot_reference_another_shops_records(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');
        $alphaData = $this->createRepair($alpha, $fixtures->branch('alpha_main'));
        $betaData = $this->createRepair($beta, $fixtures->branch('beta_main'));
        $betaCustomStatus = app(TenantContext::class)->run($beta->id, fn () => RepairStatus::create([
            'shop_id' => $beta->id,
            'key' => 'beta_custom',
            'staff_label' => 'Beta Custom',
            'public_label' => 'Beta Custom',
            'sort_order' => 90,
            'active' => true,
        ]));

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $alphaData, $betaData, $betaCustomStatus): void {
            $attempts = [
                'branch' => fn () => $this->repairRecord($alpha, $betaData['branch'], $alphaData['customer'], $alphaData['device'], $alphaData['status'], 2),
                'customer' => fn () => $this->repairRecord($alpha, $alphaData['branch'], $betaData['customer'], $alphaData['device'], $alphaData['status'], 2),
                'device' => fn () => $this->repairRecord($alpha, $alphaData['branch'], $alphaData['customer'], $betaData['device'], $alphaData['status'], 2),
                'status' => fn () => $this->repairRecord($alpha, $alphaData['branch'], $alphaData['customer'], $alphaData['device'], $betaCustomStatus, 2),
            ];

            foreach ($attempts as $attempt) {
                try {
                    DB::transaction($attempt);
                    $this->fail('Expected the cross-shop repair reference to fail.');
                } catch (QueryException $exception) {
                    $this->assertSame('23503', (string) $exception->getCode());
                }
            }
        });
    }

    public function test_repair_device_must_belong_to_the_selected_customer(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $data = $this->createRepair($alpha, $branch);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $branch, $data): void {
            $otherCustomer = Customer::factory()->create([
                'shop_id' => $alpha->id,
                'name' => 'Other Customer',
            ]);
            $otherDevice = Device::factory()->forCustomer($otherCustomer)->create();

            try {
                DB::transaction(fn () => $this->repairRecord($alpha, $branch, $data['customer'], $otherDevice, $data['status'], 2));
                $this->fail('Expected the device/customer ownership key to fail.');
            } catch (QueryException $exception) {
                $this->assertSame('23503', (string) $exception->getCode());
            }
        });
    }

    public function test_repairs_and_events_are_tenant_scoped_by_rls(): void
    {
        $fixtures = TenantFixtures::create();
        $alphaData = $this->createRepair($fixtures->shop('alpha'), $fixtures->branch('alpha_main'));
        $betaData = $this->createRepair($fixtures->shop('beta'), $fixtures->branch('beta_main'));

        $this->assertSame(0, Repair::query()->count());
        $this->assertSame(0, RepairStatusEvent::query()->count());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($alphaData): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, RepairStatusEvent::query()->count());
            $this->assertTrue(Repair::query()->whereKey($alphaData['repair']->id)->exists());
        });

        app(TenantContext::class)->run($fixtures->shop('beta')->id, function () use ($betaData): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, RepairStatusEvent::query()->count());
            $this->assertTrue(Repair::query()->whereKey($betaData['repair']->id)->exists());
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function createRepair(Shop $shop, Branch $branch): array
    {
        return app(TenantContext::class)->run($shop->id, function () use ($shop, $branch): array {
            $branch = Branch::query()->whereKey($branch->id)->sole();
            $customer = Customer::factory()->create([
                'shop_id' => $shop->id,
                'name' => 'Repair Customer',
            ]);
            $device = Device::factory()->forCustomer($customer)->create();
            $status = RepairStatus::query()
                ->where('shop_id', $shop->id)
                ->where('key', 'received')
                ->sole();

            $repair = $this->repairRecord($shop, $branch, $customer, $device, $status, 1);

            $event = RepairStatusEvent::create([
                'shop_id' => $shop->id,
                'branch_id' => $branch->id,
                'repair_id' => $repair->id,
                'repair_version' => 1,
                'from_status' => null,
                'to_status' => 'received',
                'public_label' => 'Received',
            ]);

            return compact('branch', 'customer', 'device', 'status', 'repair', 'event');
        });
    }

    private function repairRecord(
        Shop $shop,
        Branch $branch,
        Customer $customer,
        Device $device,
        RepairStatus $status,
        int $displayNumber,
    ): Repair {
        return Repair::create([
            'shop_id' => $shop->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'device_id' => $device->id,
            'display_number' => $displayNumber,
            'status_key' => $status->key,
            'version' => 1,
            'complaint' => 'Will not charge',
            'condition_note' => null,
            'sms_opt_in' => false,
            'sms_recipient_phone' => null,
        ]);
    }
}
