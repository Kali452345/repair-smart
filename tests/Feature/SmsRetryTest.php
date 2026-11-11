<?php

namespace Tests\Feature;

use App\Enums\SmsDeliveryState;
use App\Filament\Shop\Pages\TrackingLinks as TrackingLinksPage;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\AuditEvent;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Models\Shop;
use App\Models\SmsOutboxMessage;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Sms\SmsDeliveryService;
use App\Sms\SmsEligibility;
use App\Sms\SmsProvider;
use App\Sms\SmsReconciliation;
use App\Sms\SmsRetryPolicy;
use App\Sms\SmsSendResult;
use App\Sms\SmsSweep;
use App\Sms\SmsTemplates;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\FakeSmsProvider;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class SmsRetryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_retry_policy_uses_one_five_and_thirty_minute_backoff(): void
    {
        $policy = new SmsRetryPolicy;
        $retryable = SmsSendResult::failed('throttled', 'Slow down.', retryable: true);

        $this->assertSame(60, $policy->delaySeconds(1));
        $this->assertSame(300, $policy->delaySeconds(2));
        $this->assertSame(1800, $policy->delaySeconds(3));
        $this->assertSame(600, $policy->delaySeconds(2, 600));
        $this->assertSame(1800, $policy->delaySeconds(3, 60));
        $this->assertTrue($policy->shouldRetry($retryable, 3));
        $this->assertFalse($policy->shouldRetry($retryable, 4));
        $this->assertFalse($policy->shouldRetry(SmsSendResult::ambiguous('timeout', 'No response.'), 1));
        $this->assertFalse($policy->shouldRetry(SmsSendResult::failed('invalid_recipient', 'Bad number.'), 1));
    }

    public function test_temporary_failure_retries_after_backoff_then_accepts(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $fake = new FakeSmsProvider;
        $fake->queue(SmsSendResult::failed('throttled', 'Temporary throttle.', retryable: true));
        $this->app->instance(SmsProvider::class, $fake);

        $before = now()->copy();
        $this->runJob($fixtures, $message, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message, $before): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::RetryWait, $row->state);
            $this->assertSame(1, $row->attempts);
            $this->assertSame('throttled', $row->last_error_code);
            $this->assertNull($row->failed_at);
            $this->assertTrue($row->next_attempt_at->between(
                $before->copy()->addSeconds(55),
                $before->copy()->addSeconds(65),
            ));
        });

        $this->travel(61)->seconds();
        $this->runJob($fixtures, $message, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Accepted, $row->state);
            $this->assertSame(2, $row->attempts);
            $this->assertNull($row->last_error_code);
        });

        $this->assertCount(2, $fake->sent);
        $this->travelBack();
    }

    public function test_provider_retry_after_can_lengthen_the_delay(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $fake = new FakeSmsProvider;
        $fake->queue(SmsSendResult::failed('throttled', 'Use the provider window.', 600, true));
        $this->app->instance(SmsProvider::class, $fake);

        $before = now()->copy();
        $this->runJob($fixtures, $message, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message, $before): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::RetryWait, $row->state);
            $this->assertTrue($row->next_attempt_at->greaterThanOrEqualTo($before->copy()->addSeconds(595)));
        });
    }

    public function test_permanent_failure_stops_without_retry(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $fake = new FakeSmsProvider;
        $fake->queue(SmsSendResult::failed('invalid_recipient', 'The provider rejected the number.'));
        $this->app->instance(SmsProvider::class, $fake);

        $this->runJob($fixtures, $message, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Failed, $row->state);
            $this->assertSame('invalid_recipient', $row->last_error_code);
            $this->assertNull($row->next_attempt_at);
            $this->assertNotNull($row->failed_at);
        });

        $this->runJob($fixtures, $message, $fake);
        $this->assertCount(1, $fake->sent);
    }

    public function test_attempt_cap_stops_after_four_attempts(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            SmsOutboxMessage::query()->whereKey($message->id)->update(['attempts' => 3]);
        });

        $fake = new FakeSmsProvider;
        $fake->queue(SmsSendResult::failed('throttled', 'Still throttled.', retryable: true));
        $this->app->instance(SmsProvider::class, $fake);

        $this->runJob($fixtures, $message, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Failed, $row->state);
            $this->assertSame(4, $row->attempts);
            $this->assertNull($row->next_attempt_at);
            $this->assertNotNull($row->failed_at);
        });

        $this->runJob($fixtures, $message, $fake);
        $this->assertCount(1, $fake->sent);
    }

    public function test_lost_response_is_ambiguous_and_never_resent(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Lost Response Customer');
        $message = $this->intakeMessage($fixtures, $result);
        $fake = new FakeSmsProvider;
        $fake->throwOnSend(new RuntimeException('Connection closed after write.'));
        $this->app->instance(SmsProvider::class, $fake);

        $this->runJob($fixtures, $message, $fake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message, $result): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();
            $repair = Repair::query()->whereKey($result->repair->id)->sole();

            $this->assertSame(SmsDeliveryState::Ambiguous, $row->state);
            $this->assertSame('send_exception', $row->last_error_code);
            $this->assertNull($row->next_attempt_at);
            $this->assertNull($row->failed_at);
            $this->assertSame('received', $repair->status_key);
            $this->assertSame(1, $repair->version);
            $this->assertSame(1, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
        });

        $this->runJob($fixtures, $message, $fake);
        $this->assertCount(1, $fake->sent);
    }

    public function test_abandoned_send_is_swept_and_marked_ambiguous_without_resend(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);
        $shopId = $fixtures->shop('alpha')->id;
        $ownerId = (string) Str::uuid7();
        $service = app(SmsDeliveryService::class);

        $this->assertNotNull($service->claim($shopId, $message->id, $ownerId));

        app(TenantContext::class)->run($shopId, function () use ($message): void {
            SmsOutboxMessage::query()
                ->whereKey($message->id)
                ->update(['send_lease_expires_at' => now()->subMinute()]);
        });

        Queue::fake();
        $this->assertSame(1, app(SmsSweep::class)->dispatchDue());
        Queue::assertPushed(
            ProcessSmsOutboxMessage::class,
            fn (ProcessSmsOutboxMessage $job): bool => $job->messageId === $message->id,
        );

        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $this->assertCount(0, $fake->sent);

        app(TenantContext::class)->run($shopId, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Ambiguous, $row->state);
            $this->assertSame('lease_expired', $row->last_error_code);
            $this->assertSame(1, $row->attempts);
        });
    }

    public function test_consent_revoked_before_send_suppresses_without_provider_call(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Consent Customer');
        $message = $this->intakeMessage($fixtures, $result);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($result): void {
            Repair::query()->whereKey($result->repair->id)->update(['sms_opt_in' => false]);
        });

        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $this->assertCount(0, $fake->sent);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Suppressed, $row->state);
            $this->assertSame(SmsEligibility::SUPPRESS_CONSENT_REVOKED, $row->suppression_reason);
        });
    }

    public function test_inactive_branch_suppresses_without_provider_call(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures): void {
            Branch::query()->whereKey($fixtures->branch('alpha_main')->id)->update(['active' => false]);
        });

        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $this->assertCount(0, $fake->sent);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Suppressed, $row->state);
            $this->assertSame(SmsEligibility::SUPPRESS_BRANCH_INACTIVE, $row->suppression_reason);
        });
    }

    public function test_suspended_shop_suppresses_unsent_work(): void
    {
        $fixtures = TenantFixtures::create();
        $message = $this->createRepairAndMessage($fixtures);

        Shop::query()->whereKey($fixtures->shop('alpha')->id)->update(['enabled' => false]);

        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $this->assertCount(0, $fake->sent);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Suppressed, $row->state);
            $this->assertSame(SmsEligibility::SUPPRESS_SHOP_SUSPENDED, $row->suppression_reason);
        });
    }

    public function test_ready_message_is_suppressed_if_the_repair_left_ready_before_send(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Status Changed Customer');
        $repair = $this->transition($fixtures, $result->repair, 'in_progress');
        $repair = $this->transition($fixtures, $repair, 'testing');
        $repair = $this->transition($fixtures, $repair, 'ready');
        $readyMessage = $this->messageFor($fixtures, $repair, 'ready_for_collection');

        $this->transition($fixtures, $repair, 'in_progress');

        $fake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $readyMessage, $fake);

        $this->assertCount(0, $fake->sent);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($readyMessage): void {
            $row = SmsOutboxMessage::query()->whereKey($readyMessage->id)->sole();

            $this->assertSame(SmsDeliveryState::Suppressed, $row->state);
            $this->assertSame(SmsEligibility::SUPPRESS_STATUS_CHANGED, $row->suppression_reason);
        });
    }

    public function test_owner_retry_resets_ambiguous_delivery_and_audits(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Retry Customer');
        $message = $this->intakeMessage($fixtures, $result);
        $fake = new FakeSmsProvider;
        $fake->throwOnSend(new RuntimeException('Lost response.'));
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $ambiguous = $this->messageFor($fixtures, $result->repair, 'intake');
        Queue::fake();

        $this->assertTrue(app(SmsReconciliation::class)->retry($ambiguous, $fixtures->user('alpha_owner')));

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Pending, $row->state);
            $this->assertSame(0, $row->attempts);
            $this->assertNull($row->last_error_code);
            $this->assertNull($row->provider_message_id);
            $this->assertNotNull($row->next_attempt_at);
        });

        $audit = AuditEvent::query()->where('action', 'sms.delivery.retry_approved')->sole();
        $this->assertSame(['state', 'attempts', 'next_attempt_at'], $audit->changed_fields);
        Queue::assertPushed(ProcessSmsOutboxMessage::class);

        $acceptedFake = new FakeSmsProvider;
        $this->app->instance(SmsProvider::class, $acceptedFake);
        $this->runJob($fixtures, $message, $acceptedFake);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $this->assertSame(SmsDeliveryState::Accepted, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
        });
    }

    public function test_owner_can_close_an_ambiguous_delivery(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Close Customer');
        $message = $this->intakeMessage($fixtures, $result);
        $fake = new FakeSmsProvider;
        $fake->throwOnSend(new RuntimeException('Lost response.'));
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $this->assertTrue(app(SmsReconciliation::class)->markFailed($message, $fixtures->user('alpha_owner')));

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Failed, $row->state);
            $this->assertSame('operator_closed', $row->last_error_code);
            $this->assertNotNull($row->failed_at);
        });

        $this->assertSame(1, AuditEvent::query()->where('action', 'sms.delivery.failed_confirmed')->count());
    }

    public function test_front_desk_cannot_reconcile_an_ambiguous_delivery(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Desk Reconciliation Customer');
        $message = $this->intakeMessage($fixtures, $result);
        $fake = new FakeSmsProvider;
        $fake->throwOnSend(new RuntimeException('Lost response.'));
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        try {
            app(SmsReconciliation::class)->retry($message, $fixtures->user('alpha_main_desk'));
            $this->fail('Expected the front desk to be denied.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $this->assertSame(SmsDeliveryState::Ambiguous, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
        });

        $this->assertSame(0, AuditEvent::query()->where('action', 'sms.delivery.retry_approved')->count());
    }

    public function test_owner_panel_shows_ambiguous_sms_and_retries_it(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Panel Retry Customer');
        $message = $this->intakeMessage($fixtures, $result);
        $fake = new FakeSmsProvider;
        $fake->throwOnSend(new RuntimeException('Lost response.'));
        $this->app->instance(SmsProvider::class, $fake);
        $this->runJob($fixtures, $message, $fake);

        $owner = $fixtures->user('alpha_owner');
        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($fixtures->shop('alpha'));

        Livewire::test(TrackingLinksPage::class)
            ->assertSee('Ambiguous')
            ->assertSee('send_exception')
            ->assertDontSee('+233240000001')
            ->call('retrySms', $message->id)
            ->assertSee('SMS retry approved.');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $this->assertSame(SmsDeliveryState::Pending, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
        });
    }

    private function createRepairAndMessage(TenantFixtureSet $fixtures, string $customerName = 'Retry Customer'): SmsOutboxMessage
    {
        $result = $this->createRepair($fixtures, $customerName);

        return $this->intakeMessage($fixtures, $result);
    }

    private function intakeMessage(TenantFixtureSet $fixtures, RepairIntakeResult $result): SmsOutboxMessage
    {
        return $this->messageFor($fixtures, $result->repair, 'intake');
    }

    private function messageFor(TenantFixtureSet $fixtures, Repair $repair, string $eventKey): SmsOutboxMessage
    {
        return app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn (): SmsOutboxMessage => SmsOutboxMessage::query()
                ->where('repair_id', $repair->id)
                ->where('event_key', $eventKey)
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
                    'model' => 'Retry Demo',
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

    private function transition(TenantFixtureSet $fixtures, Repair $repair, string $status): Repair
    {
        return app(ChangeRepairStatus::class)->handle(
            repair: $repair,
            newStatus: $status,
            expectedVersion: $repair->version,
            actor: $fixtures->user('alpha_owner'),
        )->repair;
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
