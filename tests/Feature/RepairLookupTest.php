<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\User;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Repairs\RepairLookup;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class RepairLookupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_and_main_desk_search_only_authorized_data(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $main = $fixtures->branch('alpha_main');
        $annex = $fixtures->branch('alpha_annex');
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');

        $mainRepair = $this->createIntake($alpha, $main, $owner, 'Main Customer', '0240000001');
        $annexRepair = $this->createIntake($alpha, $annex, $owner, 'Annex Customer', '0240000001');
        $this->createIntake($alpha, $main, $owner, 'Second Main Customer', '0240000001');

        $lookup = app(RepairLookup::class);

        $mainCustomers = $lookup->customers($desk, $alpha, $main, '0240000001');
        $this->assertCount(2, $mainCustomers);
        $this->assertSame(['id', 'name', 'phone'], array_keys($mainCustomers[0]));
        $this->assertNotContains($annexRepair->customer->id, array_column($mainCustomers, 'id'));
        $this->assertNotContains($mainRepair->customer->id, array_column(
            $lookup->customers($desk, $alpha, $main, 'Annex Customer'),
            'id',
        ));

        $mainResults = $lookup->repairs($desk, $alpha, $main, $mainRepair->repair->reference);
        $this->assertCount(1, $mainResults);
        $this->assertSame($mainRepair->repair->id, $mainResults[0]['id']);

        $annexResults = $lookup->repairs($owner, $alpha, $annex, $annexRepair->repair->reference);
        $this->assertCount(1, $annexResults);
        $this->assertSame($annexRepair->repair->id, $annexResults[0]['id']);

        $this->expectException(AuthorizationException::class);
        $lookup->customers($desk, $alpha, $annex, 'Main Customer');
    }

    public function test_existing_customer_selection_requires_branch_access(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $main = $fixtures->branch('alpha_main');
        $annex = $fixtures->branch('alpha_annex');
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');

        $mainRepair = $this->createIntake($alpha, $main, $owner, 'Main Customer');
        $annexRepair = $this->createIntake($alpha, $annex, $owner, 'Annex Customer');

        $input = [
            'customer' => ['id' => $mainRepair->customer->id],
            'device' => [
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Demo 2',
                'lock_state' => 'unknown',
            ],
            'complaint' => 'Battery issue',
            'condition_note' => null,
            'sms_opt_in' => false,
        ];

        $validator = app(IntakeValidator::class);

        $validated = $validator->validate($alpha, $main, $input, $desk);
        $this->assertTrue($validated->customer->is($mainRepair->customer));

        $input['customer'] = ['id' => $annexRepair->customer->id];

        try {
            $validator->validate($alpha, $main, $input, $desk);
            $this->fail('Expected the main-only desk to lose annex customer selection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('customer.id', $exception->errors());
        }

        $validated = $validator->validate($alpha, $annex, $input, $owner);
        $this->assertTrue($validated->customer->is($annexRepair->customer));
    }

    public function test_lookup_caps_results_and_rejects_short_terms(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $main = $fixtures->branch('alpha_main');
        $desk = $fixtures->user('alpha_main_desk');

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $main): void {
            $status = RepairStatus::query()
                ->where('shop_id', $alpha->id)
                ->where('key', 'received')
                ->sole();

            for ($index = 1; $index <= 21; $index++) {
                $customer = Customer::factory()->create([
                    'shop_id' => $alpha->id,
                    'name' => 'Cap Customer '.$index,
                ]);
                $device = Device::factory()->forCustomer($customer)->create();
                Repair::create([
                    'shop_id' => $alpha->id,
                    'branch_id' => $main->id,
                    'customer_id' => $customer->id,
                    'device_id' => $device->id,
                    'display_number' => 100 + $index,
                    'status_key' => $status->key,
                    'version' => 1,
                    'complaint' => 'Lookup cap',
                    'condition_note' => null,
                    'sms_opt_in' => false,
                    'sms_recipient_phone' => null,
                ]);
            }
        });

        $results = app(RepairLookup::class)->customers($desk, $alpha, $main, 'Cap Customer');
        $this->assertCount(20, $results);

        $this->expectException(ValidationException::class);
        app(RepairLookup::class)->customers($desk, $alpha, $main, 'C');
    }

    private function createIntake(
        Shop $shop,
        Branch $branch,
        User $owner,
        string $name,
        string $phone = '0240000001',
    ): RepairIntakeResult {
        $intake = app(IntakeValidator::class)->validate($shop, $branch, [
            'customer' => ['name' => $name, 'phone' => $phone],
            'device' => [
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Demo 1',
                'lock_state' => 'unknown',
            ],
            'complaint' => 'Lookup test',
            'condition_note' => null,
            'sms_opt_in' => false,
        ], $owner);

        return app(CreateRepair::class)->handle($intake, $owner);
    }
}
