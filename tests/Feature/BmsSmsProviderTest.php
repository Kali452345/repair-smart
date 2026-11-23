<?php

namespace Tests\Feature;

use App\Enums\SmsDeliveryState;
use App\Finance\QuoteMessages;
use App\Finance\RepairFinance;
use App\Logging\SensitiveDataRedactor;
use App\Models\SmsOutboxMessage;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Sms\BmsSmsProvider;
use App\Sms\HubtelSmsProvider;
use App\Sms\SmsDeliveryReconciler;
use App\Sms\SmsMessage;
use App\Sms\SmsProvider;
use App\Sms\SmsProviderStatus;
use App\Sms\SmsSendOutcome;
use App\Sms\UnconfiguredSmsProvider;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class BmsSmsProviderTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config()->set('services.sms_provider', 'bms');
        config()->set('services.bms.sms', $this->validConfig());
        config()->set('services.hubtel.sms', []);
        $this->app->forgetInstance(SmsProvider::class);
    }

    public function test_recovery_pause_blocks_send_and_status_http_even_with_credentials(): void
    {
        Http::fake();
        config()->set('services.sms_delivery_enabled', false);

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Recovery test'));

        $this->assertSame(SmsSendOutcome::Failed, $result->outcome);
        $this->assertSame('delivery_paused', $result->errorCode);
        $this->assertNull($this->provider()->lookupStatus('bms-campaign-1'));
        Http::assertNothingSent();
    }

    public function test_send_maps_bms_quick_sms_success_and_formats_the_request(): void
    {
        Http::fake([
            'api.mnotify.com/api/sms/quick*' => Http::response([
                'status' => 'success',
                'code' => '2000',
                'message' => 'messages sent successfully',
                'summary' => [
                    '_id' => 'A59CCB70-662D-45EF-9976-1EFAD249793D',
                    'type' => 'API QUICK SMS',
                    'total_sent' => 1,
                    'international_dropped' => 0,
                    'contacts' => 1,
                    'total_rejected' => 0,
                    'numbers_sent' => ['233240000001'],
                    'credit_used' => 1,
                    'credit_left' => 1483,
                ],
            ], 200),
        ]);

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'ProFix: We received your repair. Track progress: https://repair.example/s/profix/t/abc'));

        $this->assertSame(SmsSendOutcome::Accepted, $result->outcome);
        $this->assertSame('A59CCB70-662D-45EF-9976-1EFAD249793D', $result->providerMessageId);
        $this->assertTrue($result->isAccepted());
        $this->assertFalse($result->retryable);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.mnotify.com/api/sms/quick?key=test-bms-api-key'
                && $request->method() === 'POST'
                && $request['recipient'] === ['233240000001']
                && $request['sender'] === 'ProFix'
                && $request['message'] === 'ProFix: We received your repair. Track progress: https://repair.example/s/profix/t/abc'
                && $request['is_schedule'] === false
                && $request['schedule_date'] === ''
                && ! isset($request['sms_type'])
                && ! isset($request['sms_otp']);
        });
    }

    public function test_dropped_international_or_rejected_numbers_are_permanent_failures(): void
    {
        Http::fakeSequence('api.mnotify.com/api/sms/quick*')
            ->push([
                'status' => 'success',
                'code' => '2000',
                'summary' => [
                    '_id' => 'B1111111-1111-1111-1111-111111111111',
                    'total_sent' => 0,
                    'international_dropped' => 1,
                    'total_rejected' => 0,
                ],
            ], 200)
            ->push([
                'status' => 'success',
                'code' => '2000',
                'summary' => [
                    '_id' => 'B2222222-2222-2222-2222-222222222222',
                    'total_sent' => 0,
                    'international_dropped' => 0,
                    'total_rejected' => 1,
                ],
            ], 200);

        $dropped = $this->provider()->send(new SmsMessage('+447700900123', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Failed, $dropped->outcome);
        $this->assertSame('unroutable', $dropped->errorCode);
        $this->assertFalse($dropped->retryable);

        $rejected = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Failed, $rejected->outcome);
        $this->assertSame('invalid_destination', $rejected->errorCode);
        $this->assertFalse($rejected->retryable);
    }

    public function test_error_payloads_and_http_failures_map_without_leaking_provider_details(): void
    {
        Log::spy();

        Http::fake([
            'api.mnotify.com/api/sms/quick*' => Http::sequence()
                ->push(['status' => 'error', 'message' => 'Invalid API key test-bms-api-key'], 401)
                ->push(['status' => 'error', 'message' => 'Insufficient credit balance on wallet'], 200)
                ->push(['status' => 'error', 'error' => 'Sender ID not approved for +233240000001'], 400)
                ->push(['status' => 'error', 'message' => 'All international numbers dropped'], 422)
                ->push(['status' => 'error', 'message' => 'Invalid recipient phone number +233240000001'], 422)
                ->push(['status' => 'error', 'message' => 'Malformed payload detail'], 422)
                ->push(['status' => 'error', 'message' => 'Forbidden secret detail'], 403),
            'api.mnotify.com/api/senderid/register*' => Http::response(['status' => 'success', 'code' => '2000'], 200),
        ]);

        $expectedCodes = [
            'authentication_failed',
            'insufficient_credit',
            'invalid_source',
            'unroutable',
            'invalid_destination',
            'invalid_request',
            'forbidden',
        ];

        foreach ($expectedCodes as $code) {
            $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

            $this->assertSame(SmsSendOutcome::Failed, $result->outcome, $code);
            $this->assertSame($code, $result->errorCode, $code);
            $this->assertFalse($result->retryable, $code);
            $this->assertStringNotContainsString('test-bms-api-key', (string) $result->errorMessage);
            $this->assertStringNotContainsString('+233240000001', (string) $result->errorMessage);
        }

        Log::shouldNotHaveReceived('error');
        Log::shouldNotHaveReceived('warning');
    }

    public function test_missing_campaign_id_and_malformed_responses_are_ambiguous(): void
    {
        Http::fakeSequence('api.mnotify.com/api/sms/quick*')
            ->push(['status' => 'success', 'code' => '2000', 'summary' => ['total_sent' => 1]], 200)
            ->push('not-json', 200, ['Content-Type' => 'text/plain'])
            ->push(['status' => 'unexpected_state'], 200);

        $missingId = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Ambiguous, $missingId->outcome);
        $this->assertSame('missing_message_id', $missingId->errorCode);

        $malformed = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Ambiguous, $malformed->outcome);
        $this->assertSame('invalid_response', $malformed->errorCode);

        $unknown = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Ambiguous, $unknown->outcome);
        $this->assertSame('unknown_status', $unknown->errorCode);
    }

    public function test_throttling_server_errors_and_connection_timeouts_are_classified_safely(): void
    {
        Http::fakeSequence('api.mnotify.com/api/sms/quick*')
            ->push(['error' => 'slow down'], 429, ['Retry-After' => '90'])
            ->push(['error' => 'gateway down'], 503)
            ->push(['error' => 'request timeout'], 408);

        $throttled = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Failed, $throttled->outcome);
        $this->assertSame('rate_limited', $throttled->errorCode);
        $this->assertTrue($throttled->retryable);
        $this->assertSame(90, $throttled->retryAfterSeconds);

        $unavailable = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Failed, $unavailable->outcome);
        $this->assertSame('provider_unavailable', $unavailable->errorCode);
        $this->assertTrue($unavailable->retryable);

        $timeout = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));
        $this->assertSame(SmsSendOutcome::Ambiguous, $timeout->outcome);
        $this->assertSame('provider_timeout', $timeout->errorCode);
    }

    public function test_connection_exception_is_ambiguous(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('cURL error 28: Operation timed out for key=test-bms-api-key');
        });

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Ambiguous, $result->outcome);
        $this->assertSame('connection_error', $result->errorCode);
        $this->assertStringNotContainsString('test-bms-api-key', (string) $result->errorMessage);
    }

    public function test_missing_or_invalid_configuration_fails_closed_without_a_request(): void
    {
        config()->set('services.bms.sms', []);
        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Failed, $result->outcome);
        $this->assertSame('provider_not_configured', $result->errorCode);
        Http::assertNothingSent();

        config()->set('services.bms.sms', [
            ...$this->validConfig(),
            'sender_id' => 'sender-name-too-long',
        ]);
        $this->assertSame('provider_not_configured', $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'))->errorCode);
        Http::assertNothingSent();

        config()->set('services.bms.sms', [
            ...$this->validConfig(),
            'base_url' => 'http://api.mnotify.com',
        ]);
        $this->assertSame('provider_not_configured', $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'))->errorCode);
        Http::assertNothingSent();
    }

    public function test_status_lookup_maps_bms_campaign_delivery_reports(): void
    {
        Http::fakeSequence('api.mnotify.com/api/campaign/*')
            ->push([
                'status' => 'success',
                'report' => [
                    [
                        '_id' => 60711577,
                        'recipient' => '233240000001',
                        'message' => 'private body',
                        'sender' => 'ProFix',
                        'status' => 'DELIVERED',
                        'date_sent' => '2026-11-22 19:00:00',
                        'campaign_id' => '7FE4A62A-96EB-4755-BC57-000A38C8C6EF',
                        'retries' => 0,
                    ],
                ],
            ], 200)
            ->push([
                'status' => 'success',
                'report' => [
                    ['status' => 'SUBMITTED'],
                ],
            ], 200)
            ->push([
                'status' => 'success',
                'report' => [],
            ], 200)
            ->push([
                'status' => 'success',
                'report' => [
                    ['status' => 'UNDELIVERED'],
                ],
            ], 200)
            ->push([
                'status' => 'success',
                'report' => [
                    ['status' => 'REJECTED'],
                ],
            ], 200)
            ->push([], 404)
            ->push([], 500);

        $this->assertSame(
            SmsProviderStatus::Delivered,
            $this->provider()->lookupStatus('7FE4A62A-96EB-4755-BC57-000A38C8C6EF')?->status,
        );
        $this->assertSame(
            SmsProviderStatus::Accepted,
            $this->provider()->lookupStatus('7FE4A62A-96EB-4755-BC57-000A38C8C6EF')?->status,
        );
        $this->assertSame(
            SmsProviderStatus::Accepted,
            $this->provider()->lookupStatus('7FE4A62A-96EB-4755-BC57-000A38C8C6EF')?->status,
        );
        $this->assertSame(
            SmsProviderStatus::Failed,
            $this->provider()->lookupStatus('7FE4A62A-96EB-4755-BC57-000A38C8C6EF')?->status,
        );
        $this->assertSame(
            SmsProviderStatus::Failed,
            $this->provider()->lookupStatus('7FE4A62A-96EB-4755-BC57-000A38C8C6EF')?->status,
        );
        $this->assertNull($this->provider()->lookupStatus('missing-campaign'));
        $this->assertSame(
            SmsProviderStatus::Unknown,
            $this->provider()->lookupStatus('7FE4A62A-96EB-4755-BC57-000A38C8C6EF')?->status,
        );
    }

    public function test_container_binds_bms_by_default_and_supports_hubtel_or_unconfigured_fallback(): void
    {
        $this->app->forgetInstance(SmsProvider::class);
        $this->assertInstanceOf(BmsSmsProvider::class, $this->app->make(SmsProvider::class));

        config()->set('services.bms.sms', []);
        config()->set('services.hubtel.sms', [
            'base_url' => 'https://sms.hubtel.com',
            'client_id' => 'hubtel-id',
            'client_secret' => 'hubtel-secret',
            'sender_id' => 'ProFix',
        ]);
        $this->app->forgetInstance(SmsProvider::class);
        $this->assertInstanceOf(HubtelSmsProvider::class, $this->app->make(SmsProvider::class));

        config()->set('services.hubtel.sms', []);
        $this->app->forgetInstance(SmsProvider::class);
        $this->assertInstanceOf(UnconfiguredSmsProvider::class, $this->app->make(SmsProvider::class));
    }

    public function test_end_to_end_intake_quote_and_ready_sms_deliver_and_reconcile_via_bms(): void
    {
        Http::fake([
            'api.mnotify.com/api/sms/quick*' => Http::sequence()
                ->push([
                    'status' => 'success',
                    'code' => '2000',
                    'summary' => ['_id' => 'bms-intake-campaign-1', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
                ], 200)
                ->push([
                    'status' => 'success',
                    'code' => '2000',
                    'summary' => ['_id' => 'bms-quote-campaign-2', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
                ], 200)
                ->push([
                    'status' => 'success',
                    'code' => '2000',
                    'summary' => ['_id' => 'bms-diagnosing-campaign-3', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
                ], 200)
                ->push([
                    'status' => 'success',
                    'code' => '2000',
                    'summary' => ['_id' => 'bms-in-progress-campaign-4', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
                ], 200)
                ->push([
                    'status' => 'success',
                    'code' => '2000',
                    'summary' => ['_id' => 'bms-testing-campaign-5', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
                ], 200)
                ->push([
                    'status' => 'success',
                    'code' => '2000',
                    'summary' => ['_id' => 'bms-ready-campaign-6', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
                ], 200),
            'api.mnotify.com/api/campaign/*' => Http::response([
                'status' => 'success',
                'report' => [
                    ['status' => 'DELIVERED'],
                ],
            ], 200),
        ]);

        $fixtures = TenantFixtures::create();
        $shop = $fixtures->shop('alpha');
        $branch = $fixtures->branch('alpha_main');
        $owner = $fixtures->user('alpha_owner');

        $validated = app(IntakeValidator::class)->validate(
            shop: $shop,
            branch: $branch,
            input: [
                'customer' => ['name' => 'BMS Customer', 'phone' => '0240000009'],
                'device' => ['device_type' => 'phone', 'make' => 'Apple', 'model' => 'iPhone 13', 'lock_state' => 'unknown'],
                'complaint' => 'Battery replacement',
                'condition_note' => null,
                'sms_opt_in' => true,
            ],
            actor: $owner,
        );

        $created = app(CreateRepair::class)->handle($validated, $owner);
        $repair = $created->repair;

        // 1. Quote SMS
        $quoteId = (string) Str::uuid();
        app(TenantContext::class)->run($shop->id, function () use ($repair, $owner, $quoteId): void {
            app(RepairFinance::class)->publish($repair, $owner, [
                'operation_id' => $quoteId,
                'amount' => 45000,
                'revision' => 0,
                'scope' => 'Original battery replacement',
            ]);
            app(QuoteMessages::class)->request($repair, $quoteId, $owner, true);
        });

        // 2. Ready for collection SMS
        foreach ([
            ['diagnosing', 1],
            ['in_progress', 2],
            ['testing', 3],
            ['ready', 4],
        ] as [$status, $expectedVersion]) {
            app(ChangeRepairStatus::class)->handle($repair, $status, $expectedVersion, $owner);
        }

        // Verify all 3 messages were accepted by BMS Africa with their campaign IDs
        // and sent using the shop's name ("Alpha Repairs" -> "AlphaRepair", 11 chars) as the Sender ID.
        Http::assertSent(function (Request $request): bool {
            return str_starts_with($request->url(), 'https://api.mnotify.com/api/sms/quick')
                && $request['sender'] === 'AlphaRepair';
        });

        app(TenantContext::class)->run($shop->id, function () use ($repair, $quoteId): void {
            $messages = SmsOutboxMessage::query()
                ->where('repair_id', $repair->id)
                ->orderBy('created_at')
                ->pluck('provider_message_id', 'event_key')
                ->all();

            $this->assertSame([
                'intake' => 'bms-intake-campaign-1',
                'repair_quote:'.$quoteId => 'bms-quote-campaign-2',
                'status_update:2' => 'bms-diagnosing-campaign-3',
                'status_update:3' => 'bms-in-progress-campaign-4',
                'status_update:4' => 'bms-testing-campaign-5',
                'ready_for_collection' => 'bms-ready-campaign-6',
            ], $messages);

            SmsOutboxMessage::query()
                ->where('repair_id', $repair->id)
                ->update(['accepted_at' => now()->subMinutes(5)]);
        });

        // 3. Reconcile delivery reports via BMS Africa /api/campaign/{id}
        $checked = app(SmsDeliveryReconciler::class)->reconcile();
        $this->assertGreaterThanOrEqual(6, $checked);

        app(TenantContext::class)->run($shop->id, function () use ($repair): void {
            $states = SmsOutboxMessage::query()
                ->where('repair_id', $repair->id)
                ->pluck('state')
                ->map(fn (SmsDeliveryState $state): string => $state->value)
                ->all();

            $this->assertSame(array_fill(0, 6, 'delivered'), $states);
        });
    }

    public function test_sender_id_comes_from_shop_name_without_requiring_global_sender_config(): void
    {
        config()->set('services.bms.sms', [
            'base_url' => 'https://api.mnotify.com',
            'api_key' => 'test-bms-api-key',
            'sender_id' => null,
            'timeout' => 10,
            'connect_timeout' => 5,
        ]);
        $this->app->forgetInstance(SmsProvider::class);

        $this->assertSame('ProFix Tech', SmsMessage::formatSenderId('ProFix Tech'));
        $this->assertSame('BetaRepairs', SmsMessage::formatSenderId('Beta Repairs'));
        $this->assertSame('AlphaRepair', SmsMessage::formatSenderId('Alpha Repairs'));

        Http::fake([
            'api.mnotify.com/api/sms/quick*' => Http::response([
                'status' => 'success',
                'code' => '2000',
                'summary' => ['_id' => 'bms-shop-sender-1', 'total_sent' => 1, 'total_rejected' => 0, 'international_dropped' => 0],
            ], 200),
            'api.mnotify.com/api/senderid/register*' => Http::response([
                'status' => 'success',
                'code' => '2000',
                'message' => 'Sender ID Successfully Registered.',
            ], 200),
        ]);

        $provider = $this->app->make(SmsProvider::class);
        $this->assertInstanceOf(BmsSmsProvider::class, $provider);

        $result = $provider->send(new SmsMessage('+233240000001', 'ProFix Tech: Repair ready.', 'ProFix Tech'));
        $this->assertSame(SmsSendOutcome::Accepted, $result->outcome);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.mnotify.com/api/sms/quick?key=test-bms-api-key'
                && $request['sender'] === 'ProFix Tech';
        });

        $this->assertTrue($provider->registerSenderId('ProFix Tech'));
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.mnotify.com/api/senderid/register?key=test-bms-api-key'
                && $request['sender_name'] === 'ProFix Tech';
        });
    }

    public function test_redactor_scrubs_bms_api_key_query_parameters(): void
    {
        $redactor = app(SensitiveDataRedactor::class);
        $raw = 'POST https://api.mnotify.com/api/sms/quick?key=super-secret-bms-key&recipient=233240000001 failed';
        $scrubbed = $redactor->redactString($raw);

        $this->assertStringNotContainsString('super-secret-bms-key', $scrubbed);
        $this->assertStringNotContainsString('233240000001', $scrubbed);
    }

    /**
     * @return array{base_url: string, api_key: string, sender_id: string, timeout: int, connect_timeout: int}
     */
    private function validConfig(): array
    {
        return [
            'base_url' => 'https://api.mnotify.com',
            'api_key' => 'test-bms-api-key',
            'sender_id' => 'ProFix',
            'timeout' => 10,
            'connect_timeout' => 5,
        ];
    }

    private function provider(): BmsSmsProvider
    {
        return $this->app->make(BmsSmsProvider::class);
    }
}
