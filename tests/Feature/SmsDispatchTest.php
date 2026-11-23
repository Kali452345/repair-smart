<?php

namespace Tests\Feature;

use App\Enums\SmsDeliveryState;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\SmsOutboxMessage;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Sms\SmsDeliveryService;
use App\Sms\SmsEligibility;
use App\Sms\SmsProvider;
use App\Sms\SmsSendResult;
use App\Sms\SmsSweep;
use App\Sms\SmsTemplates;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Support\FakeSmsProvider;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class SmsDispatchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_one_claim_wins_for_duplicate_jobs(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $service = app(SmsDeliveryService::class);
        $shopId = $fixtures->shop('alpha')->id;

        $first = $service->claim($shopId, $message->id, (string) Str::uuid7());

        $this->assertNotNull($first);
        $this->assertSame(SmsDeliveryState::Sending, $first->state);
        $this->assertSame(1, $first->attempts);
        $this->assertNotNull($first->send_lease_owner);
        $this->assertNotNull($first->send_lease_expires_at);

        $second = $service->claim($shopId, $message->id, (string) Str::uuid7());

        $this->assertNull($second);
    }

    public function test_abandoned_send_becomes_ambiguous_without_resend(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $service = app(SmsDeliveryService::class);
        $shopId = $fixtures->shop('alpha')->id;
        $firstOwner = (string) Str::uuid7();
        $secondOwner = (string) Str::uuid7();

        $first = $service->claim($shopId, $message->id, $firstOwner);
        $this->assertNotNull($first);

        app(TenantContext::class)->run($shopId, function () use ($message): void {
            SmsOutboxMessage::query()
                ->whereKey($message->id)
                ->update(['send_lease_expires_at' => now()->subMinute()]);
        });

        $second = $service->claim($shopId, $message->id, $secondOwner);

        $this->assertNull($second);
        $this->assertFalse($service->record($first, $firstOwner, SmsSendResult::accepted('late-provider-id')));

        app(TenantContext::class)->run($shopId, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Ambiguous, $row->state);
            $this->assertSame('lease_expired', $row->last_error_code);
            $this->assertSame(1, $row->attempts);
            $this->assertNull($row->send_lease_owner);
            $this->assertNull($row->send_lease_expires_at);
            $this->assertNull($row->provider_message_id);
        });
    }

    public function test_job_sends_with_the_fake_provider_and_records_acceptance(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);

        $this->runJob($fixtures, $message, $fake);

        $this->assertCount(1, $fake->sent);
        $this->assertSame('+233240000001', $fake->sent[0]->recipient);
        $this->assertStringContainsString('Alpha Repairs', $fake->sent[0]->body);
        $this->assertStringContainsString('/s/alpha-repairs/t/', $fake->sent[0]->body);
        $this->assertStringNotContainsString('Dispatch Customer', $fake->sent[0]->body);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Accepted, $row->state);
            $this->assertSame('fake-000001', $row->provider_message_id);
            $this->assertSame(1, $row->attempts);
            $this->assertNull($row->send_lease_owner);
            $this->assertNotNull($row->accepted_at);
        });
    }

    public function test_job_records_known_failure_and_ambiguous_exception(): void
    {
        $fixtures = TenantFixtures::create();
        $failedMessage = $this->createRepairAndMessage($fixtures, 'Failed Customer');
        $ambiguousMessage = $this->createRepairAndMessage($fixtures, 'Ambiguous Customer');

        $failedFake = new FakeSmsProvider;
        $failedFake->queue(SmsSendResult::failed('invalid_recipient', 'The provider rejected the recipient.'));
        $this->app->instance(SmsProvider::class, $failedFake);
        $this->runJob($fixtures, $failedMessage, $failedFake);

        $ambiguousFake = new FakeSmsProvider;
        $ambiguousFake->throwOnSend(new RuntimeException('Socket closed after write.'));
        $this->app->instance(SmsProvider::class, $ambiguousFake);
        $this->runJob($fixtures, $ambiguousMessage, $ambiguousFake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($failedMessage, $ambiguousMessage): void {
            $failed = SmsOutboxMessage::query()->whereKey($failedMessage->id)->sole();
            $ambiguous = SmsOutboxMessage::query()->whereKey($ambiguousMessage->id)->sole();

            $this->assertSame(SmsDeliveryState::Failed, $failed->state);
            $this->assertSame('invalid_recipient', $failed->last_error_code);
            $this->assertNotNull($failed->failed_at);
            $this->assertNull($failed->send_lease_owner);

            $this->assertSame(SmsDeliveryState::Ambiguous, $ambiguous->state);
            $this->assertSame('send_exception', $ambiguous->last_error_code);
            $this->assertNull($ambiguous->failed_at);
            $this->assertNull($ambiguous->send_lease_owner);
        });
    }

    public function test_sweep_dispatches_only_due_work_and_recovers_a_missing_dispatch(): void
    {
        $fixtures = TenantFixtures::create();
        $due = $this->createRepairAndMessage($fixtures, 'Due Customer');
        $future = $this->createRepairAndMessage($fixtures, 'Future Customer');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($future): void {
            SmsOutboxMessage::query()
                ->whereKey($future->id)
                ->update(['next_attempt_at' => now()->addHour()]);
        });

        // Reset the fake so only the sweep's dispatch is recorded. The after-commit
        // dispatch for both rows is intentionally absent, simulating a lost dispatch.
        Queue::fake();

        $dispatched = app(SmsSweep::class)->dispatchDue();

        $this->assertSame(1, $dispatched);
        Queue::assertPushed(
            ProcessSmsOutboxMessage::class,
            fn (ProcessSmsOutboxMessage $job): bool => $job->messageId === $due->id
                && $job->shopId === $fixtures->shop('alpha')->id,
        );
        Queue::assertNotPushed(
            ProcessSmsOutboxMessage::class,
            fn (ProcessSmsOutboxMessage $job): bool => $job->messageId === $future->id,
        );

        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $due, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($due): void {
            $this->assertSame(SmsDeliveryState::Accepted, SmsOutboxMessage::query()->whereKey($due->id)->sole()->state);
        });
    }

    public function test_dispatch_command_schedules_due_work(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);

        Queue::fake();

        $this->artisan('sms:dispatch-due')
            ->expectsOutputToContain('Dispatched 1 due SMS message(s).')
            ->assertSuccessful();

        Queue::assertPushed(
            ProcessSmsOutboxMessage::class,
            fn (ProcessSmsOutboxMessage $job): bool => $job->messageId === $message->id,
        );
    }

    public function test_unconfigured_provider_fails_safely_without_sending(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);

        $this->runJob($fixtures, $message, app(SmsProvider::class));

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Failed, $row->state);
            $this->assertSame('provider_not_configured', $row->last_error_code);
            $this->assertNull($row->provider_message_id);
            $this->assertNull($row->send_lease_owner);
        });
    }

    public function test_recovery_pause_preserves_pending_intents_and_attempts_then_resumes(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        config()->set('services.sms_delivery_enabled', false);
        $this->assertSame(0, app(SmsSweep::class)->dispatchDue());
        $this->runJob($fixtures, $message, $fake);
        app(TenantContext::class)->run($message->shop_id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->findOrFail($message->id);
            $this->assertSame(SmsDeliveryState::Pending, $row->state);
            $this->assertSame(0, $row->attempts);
            $this->assertNull($row->send_lease_owner);
        });
        config()->set('services.sms_delivery_enabled', true);
        $this->runJob($fixtures, $message, $fake);
        app(TenantContext::class)->run($message->shop_id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->findOrFail($message->id);
            $this->assertSame(SmsDeliveryState::Accepted, $row->state);
            $this->assertSame(1, $row->attempts);
        });
    }

    private function createRepairAndMessage(TenantFixtureSet $fixtures, string $customerName = 'Dispatch Customer'): SmsOutboxMessage
    {
        $result = $this->createRepair($fixtures, $customerName);

        return app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn (): SmsOutboxMessage => SmsOutboxMessage::query()
                ->where('repair_id', $result->repair->id)
                ->where('event_key', 'intake')
                ->sole(),
        );
    }

    private function createRepair(TenantFixtureSet $fixtures, string $customerName): RepairIntakeResult
    {
        $actor = $fixtures->user('alpha_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $fixtures->shop('alpha'),
            branch: $fixtures->branch('alpha_main'),
            input: [
                'customer' => ['name' => $customerName, 'phone' => '0240000001'],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'Dispatch Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'No power',
                'condition_note' => null,
                'sms_opt_in' => true,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function runJob(TenantFixtureSet $fixtures, SmsOutboxMessage $message, SmsProvider $provider): void
    {
        $job = new ProcessSmsOutboxMessage($fixtures->shop('alpha')->id, $message->id);

        $job->handle(
            app(SmsDeliveryService::class),
            app(SmsEligibility::class),
            $provider,
            app(SmsTemplates::class),
        );
    }
}
