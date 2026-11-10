<?php

namespace Tests\Feature;

use App\Enums\DeviceLockState;
use App\Models\Customer;
use App\Models\Device;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class IntakeValidationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_valid_new_customer_and_device_intake(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');

        $intake = app(IntakeValidator::class)->validate($alpha, $branch, $this->newIntake(), $fixtures->user('alpha_owner'));

        $this->assertNull($intake->customer);
        $this->assertSame('New Customer', $intake->customerName);
        $this->assertSame('+233240000001', $intake->customerPhone);
        $this->assertNull($intake->device);
        $this->assertSame('phone', $intake->deviceType);
        $this->assertSame('Example', $intake->deviceMake);
        $this->assertSame('Demo 1', $intake->deviceModel);
        $this->assertSame(DeviceLockState::Unknown, $intake->lockState);
        $this->assertFalse($intake->smsOptIn);
        $this->assertNull($intake->recipientPhone);
    }

    public function test_no_phone_intake_is_allowed_when_sms_is_disabled(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $input = $this->newIntake();
        $input['customer']['phone'] = null;
        $input['sms_opt_in'] = false;

        $intake = app(IntakeValidator::class)->validate($alpha, $branch, $input, $fixtures->user('alpha_owner'));

        $this->assertNull($intake->customerPhone);
        $this->assertNull($intake->recipientPhone);
    }

    public function test_sms_opt_in_requires_a_valid_customer_phone(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $input = $this->newIntake();
        $input['customer']['phone'] = null;
        $input['sms_opt_in'] = true;

        try {
            app(IntakeValidator::class)->validate($alpha, $branch, $input, $fixtures->user('alpha_owner'));
            $this->fail('Expected SMS opt-in without a phone to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sms_opt_in', $exception->errors());
        }

        $input['customer']['phone'] = '0240000001';
        $intake = app(IntakeValidator::class)->validate($alpha, $branch, $input, $fixtures->user('alpha_owner'));

        $this->assertTrue($intake->smsOptIn);
        $this->assertSame('+233240000001', $intake->recipientPhone);
    }

    public function test_existing_customer_and_device_selection_is_customer_scoped(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');

        [$firstCustomer, $firstDevice, $secondCustomer] = app(TenantContext::class)->run($alpha->id, function () use ($alpha): array {
            $first = Customer::factory()->create(['shop_id' => $alpha->id, 'name' => 'First']);
            $device = Device::factory()->forCustomer($first)->create();
            $second = Customer::factory()->create(['shop_id' => $alpha->id, 'name' => 'Second']);

            return [$first, $device, $second];
        });

        $input = $this->newIntake();
        $input['customer'] = ['id' => $firstCustomer->id];
        $input['device'] = ['id' => $firstDevice->id];

        $intake = app(IntakeValidator::class)->validate($alpha, $branch, $input, $fixtures->user('alpha_owner'));
        $this->assertTrue($intake->customer->is($firstCustomer));
        $this->assertTrue($intake->device->is($firstDevice));

        $input['customer'] = ['id' => $secondCustomer->id];

        try {
            app(IntakeValidator::class)->validate($alpha, $branch, $input, $fixtures->user('alpha_owner'));
            $this->fail('Expected the device/customer mismatch to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('device.id', $exception->errors());
        }
    }

    public function test_cross_shop_customer_and_branch_selections_fail(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $beta = $fixtures->shop('beta');
        $betaCustomer = app(TenantContext::class)->run(
            $beta->id,
            fn () => Customer::factory()->create(['shop_id' => $beta->id, 'name' => 'Beta Customer']),
        );

        $input = $this->newIntake();
        $input['customer'] = ['id' => $betaCustomer->id];

        try {
            app(IntakeValidator::class)->validate($alpha, $fixtures->branch('alpha_main'), $input, $fixtures->user('alpha_owner'));
            $this->fail('Expected cross-shop customer selection to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('customer.id', $exception->errors());
        }

        try {
            app(IntakeValidator::class)->validate($alpha, $fixtures->branch('beta_main'), $this->newIntake(), $fixtures->user('alpha_owner'));
            $this->fail('Expected cross-shop branch selection to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch', $exception->errors());
        }
    }

    public function test_disjoint_or_oversized_input_fails(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $validator = app(IntakeValidator::class);

        $input = $this->newIntake();
        $input['customer']['id'] = (string) Str::uuid7();
        $input['device']['id'] = (string) Str::uuid7();

        foreach ([
            'customer' => $input,
            'device' => $input,
            'complaint' => array_replace_recursive($this->newIntake(), ['complaint' => str_repeat('x', 501)]),
            'condition_note' => array_replace_recursive($this->newIntake(), ['condition_note' => str_repeat('x', 251)]),
            'customer.name' => array_replace_recursive($this->newIntake(), ['customer' => ['name' => str_repeat('x', 81)]]),
            'device.make' => array_replace_recursive($this->newIntake(), ['device' => ['make' => str_repeat('x', 41)]]),
        ] as $field => $payload) {
            try {
                $validator->validate($alpha, $branch, $payload, $fixtures->user('alpha_owner'));
                $this->fail("Expected {$field} validation to fail.");
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors(), "Expected errors for {$field}.");
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function newIntake(): array
    {
        return [
            'customer' => [
                'name' => 'New Customer',
                'phone' => '0240000001',
            ],
            'device' => [
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Demo 1',
                'lock_state' => 'unknown',
            ],
            'complaint' => 'Will not charge',
            'condition_note' => null,
            'sms_opt_in' => false,
        ];
    }
}
