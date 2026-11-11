<?php

namespace Tests\Feature;

use App\Enums\SmsDeliveryState;
use App\Models\Repair;
use App\Models\RepairStatusEvent;
use App\Models\SmsOutboxMessage;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class SmsOutboxSchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_recipient_and_payload_are_encrypted_and_hidden(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);

        $message = app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn () => SmsOutboxMessage::create([
                'shop_id' => $fixtures->shop('alpha')->id,
                'branch_id' => $fixtures->branch('alpha_main')->id,
                'repair_id' => $result->repair->id,
                'repair_status_event_id' => $this->eventFor($result)->id,
                'event_key' => 'intake',
                'event_type' => 'intake',
                'state' => SmsDeliveryState::Pending,
                'recipient' => '+233240000001',
                'payload' => [
                    'shop_name' => 'Alpha Repairs',
                    'tracking_url' => 'https://counter.example/s/alpha-repairs/t/token',
                    'template_key' => 'intake',
                ],
                'next_attempt_at' => now()->subMinute(),
            ]),
        );

        $rawRecipient = (string) DB::table('sms_outbox')->where('id', $message->id)->value('recipient');
        $rawPayload = (string) DB::table('sms_outbox')->where('id', $message->id)->value('payload');

        $this->assertStringNotContainsString('+233240000001', $rawRecipient);
        $this->assertStringNotContainsString('Alpha Repairs', $rawPayload);
        $this->assertStringNotContainsString('https://counter.example', $rawPayload);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($message): void {
            $fresh = SmsOutboxMessage::query()->findOrFail($message->id);

            $this->assertSame('+233240000001', $fresh->recipient);
            $this->assertSame('Alpha Repairs', $fresh->payload['shop_name']);
            $this->assertArrayNotHasKey('recipient', $fresh->toArray());
            $this->assertArrayNotHasKey('payload', $fresh->toArray());
        });
    }

    public function test_sms_outbox_is_tenant_scoped_and_does_not_leak_across_shops(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $this->createMessage($fixtures, $result, 'intake');

        $this->assertSame(0, SmsOutboxMessage::query()->count());

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
            $this->assertSame(1, SmsOutboxMessage::query()->count());
        });

        app(TenantContext::class)->run($fixtures->shop('beta')->id, function (): void {
            $this->assertSame(0, SmsOutboxMessage::query()->count());
        });
    }

    public function test_cross_shop_references_and_duplicate_event_keys_are_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);
        $this->createMessage($fixtures, $result, 'intake');

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures, $result): void {
            try {
                DB::transaction(fn () => $this->createMessage($fixtures, $result, 'intake'));
                $this->fail('Expected a duplicate event key to be rejected.');
            } catch (QueryException $exception) {
                $this->assertSame('23505', (string) $exception->getCode());
            }
        });

        app(TenantContext::class)->run($fixtures->shop('beta')->id, function () use ($fixtures, $result): void {
            try {
                DB::transaction(fn () => SmsOutboxMessage::create([
                    'shop_id' => $fixtures->shop('beta')->id,
                    'branch_id' => $fixtures->branch('alpha_main')->id,
                    'repair_id' => $result->repair->id,
                    'event_key' => 'beta-cross-shop',
                    'event_type' => 'intake',
                    'state' => SmsDeliveryState::Pending,
                    'recipient' => '+233240000001',
                    'payload' => ['shop_name' => 'Beta Repairs'],
                    'next_attempt_at' => now()->subMinute(),
                ]));
                $this->fail('Expected a cross-shop repair reference to be rejected.');
            } catch (QueryException $exception) {
                $this->assertSame('23503', (string) $exception->getCode());
            }
        });
    }

    public function test_due_work_discovery_is_internal_and_uses_the_due_indexes(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures);

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures, $result): void {
            $this->createMessage($fixtures, $result, 'due-pending', nextAttemptAt: now()->subMinute());
            $this->createMessage($fixtures, $result, 'due-retry', state: SmsDeliveryState::RetryWait, nextAttemptAt: now()->subMinute());
            $this->createMessage($fixtures, $result, 'future-pending', nextAttemptAt: now()->addHour());
            $this->createMessage($fixtures, $result, 'accepted', state: SmsDeliveryState::Accepted);

            $this->assertSame(2, SmsOutboxMessage::query()->dueForDispatch()->count());
        });

        $smsRoutes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route): string => $route->uri())
            ->filter(fn (string $uri): bool => str_contains($uri, 'sms') || str_contains($uri, 'outbox'));

        $this->assertCount(0, $smsRoutes);

        $indexes = DB::table('pg_indexes')
            ->where('tablename', 'sms_outbox')
            ->pluck('indexname')
            ->all();

        $this->assertContains('sms_outbox_due_dispatch_idx', $indexes);
        $this->assertContains('sms_outbox_expired_lease_idx', $indexes);
    }

    public function test_due_work_rolls_back_with_the_repair_transaction(): void
    {
        $fixtures = TenantFixtures::create();
        $existing = $this->createRepair($fixtures);
        $this->createMessage($fixtures, $existing, 'intake');

        $beforeRepairs = app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn (): int => Repair::query()->count(),
        );
        $beforeOutbox = app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn (): int => SmsOutboxMessage::query()->count(),
        );

        try {
            app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($fixtures): void {
                DB::transaction(function () use ($fixtures): void {
                    $result = $this->createRepair($fixtures, 'Rollback SMS Customer');
                    $this->createMessage($fixtures, $result, 'rollback-intake');

                    throw new RuntimeException('Forced outbox rollback.');
                });
            });
            $this->fail('Expected the forced rollback.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced outbox rollback.', $exception->getMessage());
        }

        app(TenantContext::class)->run($fixtures->shop('alpha')->id, function () use ($beforeRepairs, $beforeOutbox): void {
            $this->assertSame($beforeRepairs, Repair::query()->count());
            $this->assertSame($beforeOutbox, SmsOutboxMessage::query()->count());
        });
    }

    private function createRepair(TenantFixtureSet $fixtures, string $customerName = 'SMS Customer'): RepairIntakeResult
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
                    'model' => 'SMS Demo',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'No power',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
    }

    private function eventFor(RepairIntakeResult $result): RepairStatusEvent
    {
        return app(TenantContext::class)->run(
            $result->repair->shop_id,
            fn (): RepairStatusEvent => RepairStatusEvent::query()
                ->where('repair_id', $result->repair->id)
                ->orderBy('repair_version')
                ->firstOrFail(),
        );
    }

    private function createMessage(
        TenantFixtureSet $fixtures,
        RepairIntakeResult $result,
        string $eventKey,
        SmsDeliveryState $state = SmsDeliveryState::Pending,
        mixed $nextAttemptAt = null,
    ): SmsOutboxMessage {
        return app(TenantContext::class)->run(
            $fixtures->shop('alpha')->id,
            fn (): SmsOutboxMessage => SmsOutboxMessage::create([
                'shop_id' => $fixtures->shop('alpha')->id,
                'branch_id' => $fixtures->branch('alpha_main')->id,
                'repair_id' => $result->repair->id,
                'repair_status_event_id' => $this->eventFor($result)->id,
                'event_key' => $eventKey,
                'event_type' => str_starts_with($eventKey, 'ready') ? 'ready_for_collection' : 'intake',
                'state' => $state,
                'recipient' => '+233240000001',
                'payload' => ['shop_name' => 'Alpha Repairs', 'tracking_url' => 'https://counter.example/s/alpha-repairs/t/token'],
                'next_attempt_at' => $nextAttemptAt,
            ]),
        );
    }
}
