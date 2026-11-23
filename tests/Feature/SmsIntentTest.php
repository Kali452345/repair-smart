<?php

namespace Tests\Feature;

use App\Enums\SmsDeliveryState;
use App\Filament\Shop\Pages\TrackingLinks as TrackingLinksPage;
use App\Models\AuditEvent;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\RepairTrackingToken;
use App\Models\ShopSettings;
use App\Models\SmsOutboxMessage;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Shops\WorkflowManager;
use App\Sms\RepairSmsPreferences;
use App\Sms\SmsIntentRecorder;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class SmsIntentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_intake_creates_one_pending_intent_with_a_safe_payload(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Intent Customer');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($result): void {
            $message = SmsOutboxMessage::query()->sole();

            $this->assertSame(SmsIntentRecorder::INTAKE, $message->event_key);
            $this->assertSame(SmsIntentRecorder::INTAKE, $message->event_type);
            $this->assertSame(SmsDeliveryState::Pending, $message->state);
            $this->assertSame($result->event->id, $message->repair_status_event_id);
            $this->assertSame($result->repair->sms_recipient_phone, $message->recipient);
            $this->assertNotNull($message->next_attempt_at);

            $payload = $message->payload;

            $this->assertSame('intake', $payload['template_key']);
            $this->assertSame('Alpha Repairs', $payload['shop_name']);
            $this->assertMatchesRegularExpression(
                '~^https?://[^/]+/s/alpha-repairs/t/[A-Za-z0-9_-]{32}$~',
                $payload['tracking_url'],
            );

            $encoded = json_encode($payload, JSON_THROW_ON_ERROR);

            $this->assertStringNotContainsString('Intent Customer', $encoded);
            $this->assertStringNotContainsString('SMS Demo', $encoded);
            $this->assertStringNotContainsString('No power', $encoded);
        });
    }

    public function test_intake_without_consent_records_nothing(): void
    {
        $fixtures = TenantFixtures::create();
        $this->createRepair($fixtures, 'No Consent Customer', optIn: false, phone: null);

        app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn () => $this->assertSame(0, SmsOutboxMessage::query()->count()),
        );
    }

    public function test_counter_intake_replay_keeps_one_intent(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $opId = Str::uuid7()->toString();
        $payload = $this->commandPayload($opId, Str::uuid7()->toString());
        $url = $this->commandUrl($fixtures);
        $origin = ['Origin' => $this->origin()];

        $this->actingAs($owner)->postJson($url, $payload, $origin)->assertOk();
        $this->actingAs($owner)->postJson($url, $payload, $origin)->assertOk();

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(1, Repair::query()->count());
            $this->assertSame(1, SmsOutboxMessage::query()->count());
            $this->assertSame(SmsIntentRecorder::INTAKE, SmsOutboxMessage::query()->sole()->event_key);
        });
    }

    public function test_second_ready_transition_keeps_one_ready_intent(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Ready Customer');
        $repair = $result->repair;

        $repair = $this->transition($fixtures, $repair, 'in_progress');
        $repair = $this->transition($fixtures, $repair, 'testing');
        $repair = $this->transition($fixtures, $repair, 'ready');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($repair): void {
            $firstReady = RepairStatusEvent::query()
                ->where('repair_id', $repair->id)
                ->where('to_status', 'ready')
                ->orderBy('repair_version')
                ->firstOrFail();

            $this->assertSame(1, SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::READY_FOR_COLLECTION)
                ->count());
            $this->assertSame($firstReady->id, SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::READY_FOR_COLLECTION)
                ->sole()
                ->repair_status_event_id);
        });

        $repair = $this->transition($fixtures, $repair, 'in_progress');
        $repair = $this->transition($fixtures, $repair, 'testing');
        $this->transition($fixtures, $repair, 'ready');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(1, SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::READY_FOR_COLLECTION)
                ->count());
        });
    }

    public function test_ready_is_suppressed_when_collection_messaging_is_disabled(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Disabled Collection Customer');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures): void {
            ShopSettings::query()
                ->where('shop_id', $fixtures->shop('alpha')->id)
                ->update(['collection_sms_enabled' => false]);
        });

        $repair = $result->repair;
        $repair = $this->transition($fixtures, $repair, 'in_progress');
        $repair = $this->transition($fixtures, $repair, 'testing');
        $this->transition($fixtures, $repair, 'ready');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $ready = SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::READY_FOR_COLLECTION)
                ->sole();

            $this->assertSame(SmsDeliveryState::Suppressed, $ready->state);
            $this->assertSame(SmsIntentRecorder::SUPPRESS_COLLECTION_DISABLED, $ready->suppression_reason);
            $this->assertNull($ready->recipient);
            $this->assertNull($ready->next_attempt_at);
            $this->assertSame(SmsDeliveryState::Pending, SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::INTAKE)
                ->sole()
                ->state);
        });
    }

    public function test_owner_opt_out_suppresses_unsent_messages_and_audits_once(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Opt Out Customer');
        $repair = $this->transition($fixtures, $result->repair, 'in_progress');
        $repair = $this->transition($fixtures, $repair, 'testing');
        $this->transition($fixtures, $repair, 'ready');

        $suppressed = app(RepairSmsPreferences::class)->optOut($result->repair, $fixtures->user('alpha_owner'));

        $this->assertSame(4, $suppressed);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($result): void {
            $this->assertFalse(Repair::query()->whereKey($result->repair->id)->sole()->sms_opt_in);

            foreach (SmsOutboxMessage::query()->get() as $message) {
                $this->assertSame(SmsDeliveryState::Suppressed, $message->state);
                $this->assertSame(RepairSmsPreferences::SUPPRESS_OWNER_OPT_OUT, $message->suppression_reason);
                $this->assertNotNull($message->suppressed_at);
                $this->assertNull($message->next_attempt_at);
            }
        });

        $audit = AuditEvent::query()->where('action', 'repair.sms_opted_out')->sole();

        $this->assertSame(['sms_opt_in', 'sms_outbox'], $audit->changed_fields);
        $this->assertSame($result->repair->id, $audit->target_id);
        $this->assertStringNotContainsString('+233240000001', (string) $audit->summary);

        $this->assertSame(0, app(RepairSmsPreferences::class)->optOut($result->repair, $fixtures->user('alpha_owner')));
        $this->assertSame(1, AuditEvent::query()->where('action', 'repair.sms_opted_out')->count());
    }

    public function test_non_owner_cannot_opt_out(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Desk Customer');

        try {
            app(RepairSmsPreferences::class)->optOut($result->repair, $fixtures->user('alpha_main_desk'));
            $this->fail('Expected a front-desk user to be denied.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($result): void {
            $this->assertTrue(Repair::query()->whereKey($result->repair->id)->sole()->sms_opt_in);
            $this->assertSame(1, SmsOutboxMessage::query()
                ->where('state', SmsDeliveryState::Pending->value)
                ->count());
        });

        $this->assertSame(0, AuditEvent::query()->where('action', 'repair.sms_opted_out')->count());
    }

    public function test_disabling_collection_sms_suppresses_unsent_ready_messages(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Workflow Customer');
        $repair = $this->transition($fixtures, $result->repair, 'in_progress');
        $repair = $this->transition($fixtures, $repair, 'testing');
        $this->transition($fixtures, $repair, 'ready');

        app(WorkflowManager::class)->update(
            shop: $fixtures->shop('alpha'),
            collectionSmsEnabled: false,
            statuses: $this->statusesFor($fixtures->shop('alpha')->id),
            actor: $fixtures->user('alpha_owner'),
        );

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $ready = SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::READY_FOR_COLLECTION)
                ->sole();

            $this->assertSame(SmsDeliveryState::Suppressed, $ready->state);
            $this->assertSame(SmsIntentRecorder::SUPPRESS_COLLECTION_DISABLED, $ready->suppression_reason);
            $this->assertSame(SmsDeliveryState::Pending, SmsOutboxMessage::query()
                ->where('event_key', SmsIntentRecorder::INTAKE)
                ->sole()
                ->state);
        });

        $audit = AuditEvent::query()->where('action', 'shop.workflow.updated')->sole();

        $this->assertContains('sms_outbox', $audit->changed_fields);
    }

    public function test_failed_repair_transaction_rolls_back_repair_token_and_intent(): void
    {
        $fixtures = TenantFixtures::create();

        try {
            DB::transaction(function () use ($fixtures): void {
                $this->createRepair($fixtures, 'Rollback Intent Customer');
                throw new RuntimeException('Forced intent rollback.');
            });
            $this->fail('Expected the forced rollback.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced intent rollback.', $exception->getMessage());
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(0, Repair::query()->count());
            $this->assertSame(0, RepairTrackingToken::query()->count());
            $this->assertSame(0, SmsOutboxMessage::query()->count());
        });
    }

    public function test_owner_panel_turns_off_sms_for_a_repair(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Panel Opt Out Customer');
        $owner = $fixtures->user('alpha_owner');

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($fixtures->shop('alpha'));

        Livewire::test(TrackingLinksPage::class)
            ->assertSee('SMS')
            ->call('disableSms', $result->repair->id)
            ->assertSee('Future SMS is off for this repair.');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($result): void {
            $this->assertFalse(Repair::query()->whereKey($result->repair->id)->sole()->sms_opt_in);
            $this->assertSame(SmsDeliveryState::Suppressed, SmsOutboxMessage::query()->sole()->state);
        });

        $this->assertSame(1, AuditEvent::query()->where('action', 'repair.sms_opted_out')->count());
    }

    private function createRepair(
        TenantFixtureSet $fixtures,
        string $customerName,
        bool $optIn = true,
        ?string $phone = '0240000001',
    ): RepairIntakeResult {
        $actor = $fixtures->user('alpha_owner');

        $intake = app(IntakeValidator::class)->validate(
            shop: $fixtures->shop('alpha'),
            branch: $fixtures->branch('alpha_main'),
            input: [
                'customer' => ['name' => $customerName, 'phone' => $phone],
                'device' => [
                    'device_type' => 'phone',
                    'make' => 'Example',
                    'model' => 'SMS Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'No power',
                'condition_note' => null,
                'sms_opt_in' => $optIn,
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

    /**
     * @return array<int, array{key: string, staff_label: string, public_label: string}>
     */
    private function statusesFor(string $shopId): array
    {
        return app(TenantContext::class)->run($shopId, fn (): array => RepairStatus::query()
            ->where('shop_id', $shopId)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (RepairStatus $status): array => [
                'key' => $status->key,
                'staff_label' => $status->staff_label,
                'public_label' => $status->public_label,
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function commandPayload(string $opId, string $repairId): array
    {
        return [
            'op_id' => $opId,
            'type' => 'intake',
            'repair_id' => $repairId,
            'expected_version' => null,
            'data' => [
                'customer' => [
                    'name' => 'Replay Customer',
                    'phone' => '0240000001',
                ],
                'device' => [
                    'type' => 'phone',
                    'brand' => 'Example',
                    'model' => 'Replay Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Will not charge',
                'condition_note' => null,
                'sms_opt_in' => true,
            ],
        ];
    }

    private function commandUrl(TenantFixtureSet $fixtures): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'
            .$fixtures->branch('alpha_main')->id
            .'/commands';
    }

    private function origin(): string
    {
        $parts = parse_url((string) config('app.url'));

        $origin = strtolower($parts['scheme']).'://'.strtolower($parts['host']);

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
