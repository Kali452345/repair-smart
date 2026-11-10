<?php

namespace Tests\Feature;

use App\Customers\PhoneNormalizer;
use App\Enums\DeviceLockState;
use App\Models\Customer;
use App\Models\Device;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class CustomerDeviceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_phone_numbers_normalize_to_e164_and_invalid_values_are_rejected(): void
    {
        $normalizer = app(PhoneNormalizer::class);

        $this->assertSame('+233240000001', $normalizer->normalize('0240000001'));
        $this->assertSame('+233200000001', $normalizer->normalize('+233 20 000 0001'));
        $this->assertSame('+233200000001', $normalizer->normalize('020 000 0001'));
        $this->assertNull($normalizer->normalize(''));
        $this->assertNull($normalizer->normalize(null));

        try {
            $normalizer->normalize('123');
            $this->fail('Expected a short invalid number to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('phone', $exception->errors());
        }

        try {
            $normalizer->normalize('not-a-phone');
            $this->fail('Expected a non-numeric value to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('phone', $exception->errors());
        }
    }

    public function test_two_customers_can_share_the_same_phone(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $phone = app(PhoneNormalizer::class)->normalize('0240000001');

        app(TenantContext::class)->run($alpha->id, function () use ($alpha, $phone): void {
            Customer::create([
                'shop_id' => $alpha->id,
                'name' => 'First Customer',
                'phone' => $phone,
            ]);
            Customer::create([
                'shop_id' => $alpha->id,
                'name' => 'Second Customer',
                'phone' => $phone,
            ]);

            $this->assertSame(2, Customer::query()->where('shop_id', $alpha->id)->count());
            $this->assertSame(2, Customer::query()->where('phone', $phone)->count());
        });
    }

    public function test_device_and_customer_relationships_and_lock_state(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $customer = Customer::factory()->create([
                'shop_id' => $alpha->id,
                'name' => 'Device Customer',
                'phone' => null,
            ]);
            $device = Device::factory()->forCustomer($customer)->create([
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Demo 1',
                'lock_state' => DeviceLockState::Locked,
            ]);

            $this->assertTrue($device->customer->is($customer));
            $this->assertTrue($customer->devices->contains($device));
            $this->assertSame(DeviceLockState::Locked, $device->fresh()->lock_state);
        });
    }

    public function test_cross_shop_device_customer_reference_is_rejected_by_postgresql(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');

        $alphaCustomer = app(TenantContext::class)->run(
            $alpha->id,
            fn () => Customer::factory()->create([
                'shop_id' => $alpha->id,
                'name' => 'Alpha Customer',
            ]),
        );

        app(TenantContext::class)->run($beta->id, function () use ($beta, $alphaCustomer): void {
            try {
                DB::transaction(fn () => Device::create([
                    'shop_id' => $beta->id,
                    'customer_id' => $alphaCustomer->id,
                    'device_type' => 'phone',
                    'make' => 'Cross',
                    'model' => 'Shop',
                    'lock_state' => DeviceLockState::Unknown,
                ]));

                $this->fail('Expected the composite foreign key to reject the cross-shop device.');
            } catch (QueryException $exception) {
                $this->assertSame('23503', (string) $exception->getCode());
            }
        });
    }

    public function test_customers_and_devices_are_tenant_scoped_by_rls(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');

        $alphaCustomer = app(TenantContext::class)->run($alpha->id, function () use ($alpha): Customer {
            $customer = Customer::factory()->create([
                'shop_id' => $alpha->id,
                'name' => 'Alpha Customer',
            ]);
            Device::factory()->forCustomer($customer)->create();

            return $customer;
        });
        $betaCustomer = app(TenantContext::class)->run($beta->id, function () use ($beta): Customer {
            $customer = Customer::factory()->create([
                'shop_id' => $beta->id,
                'name' => 'Beta Customer',
            ]);
            Device::factory()->forCustomer($customer)->create();

            return $customer;
        });

        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(0, Device::query()->count());

        app(TenantContext::class)->run($alpha->id, function () use ($alphaCustomer): void {
            $this->assertSame(1, Customer::query()->count());
            $this->assertSame(1, Device::query()->count());
            $this->assertTrue(Customer::query()->whereKey($alphaCustomer->id)->exists());
        });

        app(TenantContext::class)->run($beta->id, function () use ($betaCustomer): void {
            $this->assertSame(1, Customer::query()->count());
            $this->assertSame(1, Device::query()->count());
            $this->assertTrue(Customer::query()->whereKey($betaCustomer->id)->exists());
        });
    }

    public function test_invalid_phone_storage_is_rejected_by_database_check(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            try {
                DB::transaction(fn () => Customer::create([
                    'shop_id' => $alpha->id,
                    'name' => 'Invalid Phone',
                    'phone' => '123',
                ]));

                $this->fail('Expected the phone format check to reject the value.');
            } catch (QueryException $exception) {
                $this->assertSame('23514', (string) $exception->getCode());
            }
        });
    }
}
