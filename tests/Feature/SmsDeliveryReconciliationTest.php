<?php

namespace Tests\Feature;

use App\Enums\SmsDeliveryState;
use App\Filament\Shop\Pages\TrackingLinks as TrackingLinksPage;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Models\SmsOutboxMessage;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Sms\SmsDeliveryReconciler;
use App\Sms\SmsProvider;
use App\Sms\SmsProviderStatus;
use App\Sms\SmsStatusResult;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\Support\FakeSmsProvider;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class SmsDeliveryReconciliationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_delivered_status_advances_accepted_and_preserves_the_repair(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-delivered-1');
        $this->fakeStatus('hubtel-delivered-1', new SmsStatusResult(SmsProviderStatus::Delivered));

        $checked = $this->reconciler()->reconcile();

        $this->assertSame(1, $checked);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message, $result): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();
            $repair = Repair::query()->whereKey($result->repair->id)->sole();

            $this->assertSame(SmsDeliveryState::Delivered, $row->state);
            $this->assertNotNull($row->delivered_at);
            $this->assertNull($row->failed_at);
            $this->assertNull($row->last_error_code);
            $this->assertNotNull($row->last_status_checked_at);
            $this->assertSame('received', $repair->status_key);
            $this->assertSame(1, $repair->version);
            $this->assertSame(1, RepairStatusEvent::query()->where('repair_id', $repair->id)->count());
        });
    }

    public function test_failed_status_advances_accepted_and_keeps_a_sanitized_error(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-failed-1');
        $this->fakeStatus('hubtel-failed-1', new SmsStatusResult(
            SmsProviderStatus::Failed,
            'hubtel_delivery_failed',
            'Hubtel reports that the message was not delivered.',
        ));

        $this->assertSame(1, $this->reconciler()->reconcile());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Failed, $row->state);
            $this->assertNotNull($row->failed_at);
            $this->assertNull($row->delivered_at);
            $this->assertSame('hubtel_delivery_failed', $row->last_error_code);
            $this->assertStringNotContainsString('+233240000001', (string) $row->last_error_message);
        });
    }

    public function test_duplicate_and_delayed_statuses_do_not_regress_delivered(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-delivered-2');
        $this->fakeStatus('hubtel-delivered-2', new SmsStatusResult(SmsProviderStatus::Delivered));

        $this->assertSame(1, $this->reconciler()->reconcile());

        $deliveredAt = app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn () => SmsOutboxMessage::query()->whereKey($message->id)->sole()->delivered_at?->toIso8601String(),
        );

        $this->travel(2)->minutes();
        $this->fakeStatus('hubtel-delivered-2', new SmsStatusResult(SmsProviderStatus::Failed, 'late_failure', 'Late failure.'));

        $this->assertSame(0, $this->reconciler()->reconcile());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message, $deliveredAt): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Delivered, $row->state);
            $this->assertSame($deliveredAt, $row->delivered_at?->toIso8601String());
            $this->assertNull($row->failed_at);

            $this->assertFalse(app(SmsDeliveryReconciler::class)->apply(
                $row,
                new SmsStatusResult(SmsProviderStatus::Failed, 'late_failure', 'Late failure.'),
            ));
        });

        $this->travelBack();
    }

    public function test_unknown_or_missing_status_leaves_accepted_unchanged(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-unknown-1');
        $this->fakeStatus('hubtel-unknown-1', new SmsStatusResult(SmsProviderStatus::Unknown));

        $this->assertSame(1, $this->reconciler()->reconcile());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $row = SmsOutboxMessage::query()->whereKey($message->id)->sole();

            $this->assertSame(SmsDeliveryState::Accepted, $row->state);
            $this->assertNotNull($row->last_status_checked_at);
            $this->assertNull($row->delivered_at);
            $this->assertNull($row->failed_at);
        });

        $this->travel(2)->minutes();
        $this->app->instance(SmsProvider::class, new FakeSmsProvider);

        $this->assertSame(1, $this->reconciler()->reconcile());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $this->assertSame(SmsDeliveryState::Accepted, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
        });

        $this->travelBack();
    }

    public function test_reconcile_skips_recently_checked_rows_until_the_poll_window(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-window-1');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            SmsOutboxMessage::query()
                ->whereKey($message->id)
                ->update(['last_status_checked_at' => now()]);
        });

        $this->fakeStatus('hubtel-window-1', new SmsStatusResult(SmsProviderStatus::Delivered));

        $this->assertSame(0, $this->reconciler()->reconcile());

        $this->travel(61)->seconds();
        $this->assertSame(1, $this->reconciler()->reconcile());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $this->assertSame(SmsDeliveryState::Delivered, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
        });

        $this->travelBack();
    }

    public function test_reconcile_processes_accepted_messages_across_shops(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $this->createRepair($fixtures, 'alpha');
        $beta = $this->createRepair($fixtures, 'beta', 'Beta Reconcile Customer');
        $alphaMessage = $this->acceptedMessage($fixtures, $alpha, 'hubtel-alpha-1', 'alpha');
        $betaMessage = $this->acceptedMessage($fixtures, $beta, 'hubtel-beta-1', 'beta');

        $fake = new FakeSmsProvider;
        $fake->withStatus('hubtel-alpha-1', new SmsStatusResult(SmsProviderStatus::Delivered));
        $fake->withStatus('hubtel-beta-1', new SmsStatusResult(SmsProviderStatus::Delivered));
        $this->app->instance(SmsProvider::class, $fake);

        $this->assertSame(2, $this->reconciler()->reconcile());

        foreach (['alpha' => $alphaMessage, 'beta' => $betaMessage] as $shop => $message) {
            app(TenantContext::class)->run($fixtures->shop($shop)->id, function () use ($message): void {
                $this->assertSame(SmsDeliveryState::Delivered, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
            });
        }
    }

    public function test_delivery_command_runs_the_reconciler(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-command-1');
        $this->fakeStatus('hubtel-command-1', new SmsStatusResult(SmsProviderStatus::Delivered));

        $this->artisan('sms:reconcile-delivery')
            ->expectsOutputToContain('Checked 1 accepted SMS message(s).')
            ->assertSuccessful();

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $this->assertSame(SmsDeliveryState::Delivered, SmsOutboxMessage::query()->whereKey($message->id)->sole()->state);
        });
    }

    public function test_no_sms_callback_route_is_registered_for_polling_only(): void
    {
        $smsRoutes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route): string => $route->uri())
            ->filter(fn (string $uri): bool => str_contains($uri, 'sms') || str_contains($uri, 'outbox'));

        $this->assertCount(0, $smsRoutes);
    }

    public function test_owner_panel_shows_delivered_status_without_recipient_data(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'alpha', 'Panel Delivered Customer');
        $message = $this->acceptedMessage($fixtures, $result, 'hubtel-panel-1');
        $this->fakeStatus('hubtel-panel-1', new SmsStatusResult(SmsProviderStatus::Delivered));
        $this->reconciler()->reconcile();

        $this->actingAs($fixtures->user('alpha_owner'));
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($fixtures->shop('alpha'));

        Livewire::test(TrackingLinksPage::class)
            ->assertSee('Delivered')
            ->assertDontSee('+233240000001');
    }

    private function createRepair(
        TenantFixtureSet $fixtures,
        string $shopKey = 'alpha',
        string $customerName = 'Reconcile Customer',
    ): RepairIntakeResult {
        $shop = $fixtures->shop($shopKey);
        $branch = $fixtures->branch($shopKey.'_main');
        $actor = $fixtures->user($shopKey.'_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $shop,
            branch: $branch,
            input: [
                'customer' => ['name' => $customerName, 'phone' => '0240000001'],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'Reconcile Demo',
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

    private function acceptedMessage(
        TenantFixtureSet $fixtures,
        RepairIntakeResult $result,
        string $providerMessageId,
        string $shopKey = 'alpha',
    ): SmsOutboxMessage {
        $message = app(TenantContext::class)->run(
            $fixtures->shop($shopKey)->id,
            fn (): SmsOutboxMessage => SmsOutboxMessage::query()
                ->where('repair_id', $result->repair->id)
                ->where('event_key', 'intake')
                ->sole(),
        );

        app(TenantContext::class)->run($fixtures->shop($shopKey)->id, function () use ($message, $providerMessageId): void {
            SmsOutboxMessage::query()
                ->whereKey($message->id)
                ->update([
                    'state' => SmsDeliveryState::Accepted->value,
                    'provider_message_id' => $providerMessageId,
                    'accepted_at' => now(),
                    'attempts' => 1,
                    'next_attempt_at' => null,
                    'send_lease_owner' => null,
                    'send_lease_expires_at' => null,
                    'last_status_checked_at' => null,
                ]);
        });

        return app(TenantContext::class)->run(
            $fixtures->shop($shopKey)->id,
            fn (): SmsOutboxMessage => SmsOutboxMessage::query()->whereKey($message->id)->sole(),
        );
    }

    private function fakeStatus(string $providerMessageId, SmsStatusResult $status): FakeSmsProvider
    {
        $fake = new FakeSmsProvider;
        $fake->withStatus($providerMessageId, $status);
        $this->app->instance(SmsProvider::class, $fake);

        return $fake;
    }

    private function reconciler(): SmsDeliveryReconciler
    {
        return app(SmsDeliveryReconciler::class);
    }
}
