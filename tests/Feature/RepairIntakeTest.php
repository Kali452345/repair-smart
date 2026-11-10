<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class RepairIntakeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_intake_creates_customer_device_repair_event_and_audit(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');
        $intake = app(IntakeValidator::class)->validate($alpha, $branch, $this->intakeInput(), $owner);

        $result = app(CreateRepair::class)->handle($intake, $owner);

        $this->assertSame('RS-000001', $result->repair->reference);
        $this->assertSame(1, $result->repair->version);
        $this->assertSame('received', $result->repair->status_key);
        $this->assertSame('New Customer', $result->customer->name);
        $this->assertSame('Example', $result->device->make);
        $this->assertSame('Received', $result->event->public_label);
        $this->assertSame(2, $result->branch->next_display_number);

        app(TenantContext::class)->run($alpha->id, function () use ($result): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, RepairStatusEvent::query()->count());
            $this->assertSame(2, (int) Branch::query()->whereKey($result->branch->id)->value('next_display_number'));
        });

        $audit = AuditEvent::query()->where('action', 'repair.intake')->sole();
        $this->assertSame($result->repair->id, $audit->target_id);
        $this->assertSame($owner->id, $audit->actor_user_id);
        $this->assertSame(['customer', 'device', 'status', 'version'], $audit->changed_fields);
    }

    public function test_second_intake_gets_a_distinct_branch_reference(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');
        $action = app(CreateRepair::class);
        $validator = app(IntakeValidator::class);

        $first = $action->handle($validator->validate($alpha, $branch, $this->intakeInput(), $owner));
        $second = $action->handle($validator->validate($alpha, $branch, $this->intakeInput('Second Customer'), $owner));

        $this->assertSame('RS-000001', $first->repair->reference);
        $this->assertSame('RS-000002', $second->repair->reference);
        $this->assertNotSame($first->repair->id, $second->repair->id);
        $this->assertSame(3, $second->branch->next_display_number);
    }

    public function test_existing_customer_and_device_are_reused(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');

        [$customer, $device] = app(TenantContext::class)->run($alpha->id, function () use ($alpha): array {
            $customer = Customer::factory()->create(['shop_id' => $alpha->id, 'name' => 'Existing Customer']);
            $device = Device::factory()->forCustomer($customer)->create();

            return [$customer, $device];
        });

        $input = $this->intakeInput();
        $input['customer'] = ['id' => $customer->id];
        $input['device'] = ['id' => $device->id];

        $intake = app(IntakeValidator::class)->validate($alpha, $branch, $input, $owner);
        $result = app(CreateRepair::class)->handle($intake, $owner);

        $this->assertTrue($result->customer->is($customer));
        $this->assertTrue($result->device->is($device));

        app(TenantContext::class)->run($alpha->id, function (): void {
            $this->assertSame(1, Customer::query()->count());
            $this->assertSame(1, Device::query()->count());
        });
    }

    public function test_failed_intake_rolls_back_new_records_and_counter(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');
        $validator = app(IntakeValidator::class);
        $action = app(CreateRepair::class);

        $first = $action->handle($validator->validate($alpha, $branch, $this->intakeInput(), $owner), $owner);

        try {
            DB::transaction(fn () => $action->handle(
                $validator->validate($alpha, $branch, $this->intakeInput('Rollback Customer'), $owner),
                $owner,
                $first->repair->id,
            ));
            $this->fail('Expected the duplicate repair ID to fail.');
        } catch (QueryException $exception) {
            $this->assertSame('23505', (string) $exception->getCode());
        }

        app(TenantContext::class)->run($alpha->id, function () use ($first): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, RepairStatusEvent::query()->count());
            $this->assertSame(2, (int) Branch::query()->whereKey($first->branch->id)->value('next_display_number'));
            $this->assertDatabaseMissing('customers', ['name' => 'Rollback Customer']);
        });

        $this->assertSame(1, AuditEvent::query()->where('action', 'repair.intake')->count());
    }

    public function test_no_phone_intake_stores_no_sms_recipient(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');

        $input = $this->intakeInput();
        $input['customer']['phone'] = null;
        $input['sms_opt_in'] = false;

        $result = app(CreateRepair::class)->handle(
            app(IntakeValidator::class)->validate($alpha, $branch, $input, $owner),
            $owner,
        );

        $this->assertFalse($result->repair->sms_opt_in);
        $this->assertNull($result->repair->sms_recipient_phone);
        $this->assertNull($result->customer->phone);
    }

    /**
     * @return array<string, mixed>
     */
    private function intakeInput(string $customerName = 'New Customer'): array
    {
        return [
            'customer' => [
                'name' => $customerName,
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
