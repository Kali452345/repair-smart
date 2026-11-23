<?php

namespace Tests\Feature;

use App\Sms\HubtelSmsProvider;
use App\Sms\SmsMessage;
use App\Sms\SmsProvider;
use App\Sms\SmsProviderStatus;
use App\Sms\SmsSendOutcome;
use App\Sms\UnconfiguredSmsProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class HubtelSmsProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config()->set('services.hubtel.sms', $this->validConfig());
    }

    public function test_recovery_pause_blocks_send_and_status_http_even_with_credentials(): void
    {
        Http::fake();
        config()->set('services.sms_delivery_enabled', false);
        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Recovery test'));
        $this->assertSame(SmsSendOutcome::Failed, $result->outcome);
        $this->assertSame('delivery_paused', $result->errorCode);
        $this->assertNull($this->provider()->lookupStatus('synthetic-id'));
        Http::assertNothingSent();
    }

    public function test_send_maps_hubtel_success_and_formats_the_recipient(): void
    {
        Http::fake([
            'sms.hubtel.com/v1/messages/send' => Http::response([
                'rate' => 0.03,
                'messageId' => 'hubtel-message-1',
                'status' => 0,
                'networkId' => '62001',
                'clientReference' => null,
                'statusDescription' => 'request submitted successfully',
            ], 200),
        ]);

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello from Alpha Repairs.'));

        $this->assertSame(SmsSendOutcome::Accepted, $result->outcome);
        $this->assertSame('hubtel-message-1', $result->providerMessageId);
        $this->assertTrue($result->isAccepted());
        $this->assertFalse($result->retryable);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://sms.hubtel.com/v1/messages/send'
                && $request->method() === 'POST'
                && $request['From'] === 'ProFix'
                && $request['To'] === '233240000001'
                && $request['Content'] === 'Hello from Alpha Repairs.'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-client-id:test-client-secret'));
        });
    }

    public function test_http_201_with_status_zero_and_message_id_is_accepted(): void
    {
        Http::fake([
            '*' => Http::response([
                'messageId' => 'hubtel-201',
                'status' => 0,
                'statusDescription' => 'request submitted successfully',
            ], 201),
        ]);

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Accepted, $result->outcome);
        $this->assertSame('hubtel-201', $result->providerMessageId);
    }

    public function test_known_hubtel_status_codes_are_permanent_failures(): void
    {
        $cases = [
            1 => 'invalid_destination',
            2 => 'invalid_source',
            3 => 'content_too_long',
            4 => 'unroutable',
            5 => 'invalid_delivery_time',
            6 => 'rejected_content',
            7 => 'parameter_not_allowed',
            8 => 'invalid_parameter',
            12 => 'insufficient_credit',
            100 => 'invalid_request',
        ];

        $sequence = Http::fakeSequence('*');

        foreach ($cases as $status => $code) {
            $sequence->push([
                'status' => $status,
                'statusDescription' => 'provider detail that must not become the operator message',
            ], 200);
        }

        foreach ($cases as $status => $code) {
            $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

            $this->assertSame(SmsSendOutcome::Failed, $result->outcome, "Status {$status}");
            $this->assertSame($code, $result->errorCode, "Status {$status}");
            $this->assertFalse($result->retryable, "Status {$status}");
            $this->assertStringNotContainsString('provider detail', (string) $result->errorMessage);
        }
    }

    public function test_missing_message_id_and_malformed_responses_are_ambiguous(): void
    {
        Http::fakeSequence('*')
            ->push(['status' => 0], 200)
            ->push('not-json', 200, ['Content-Type' => 'text/plain']);

        $missingId = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Ambiguous, $missingId->outcome);
        $this->assertSame('missing_message_id', $missingId->errorCode);

        $malformed = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Ambiguous, $malformed->outcome);
        $this->assertSame('invalid_response', $malformed->errorCode);
    }

    public function test_authentication_credit_and_forbidden_errors_are_not_retried(): void
    {
        $cases = [
            401 => 'authentication_failed',
            402 => 'insufficient_credit',
            403 => 'forbidden',
        ];

        $sequence = Http::fakeSequence('*');

        foreach ($cases as $status => $code) {
            $sequence->push(['error' => 'secret provider body'], $status);
        }

        foreach ($cases as $status => $code) {
            $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

            $this->assertSame(SmsSendOutcome::Failed, $result->outcome, "HTTP {$status}");
            $this->assertSame($code, $result->errorCode, "HTTP {$status}");
            $this->assertFalse($result->retryable, "HTTP {$status}");
            $this->assertStringNotContainsString('secret provider body', (string) $result->errorMessage);
        }
    }

    public function test_throttling_and_server_errors_are_retryable(): void
    {
        Http::fakeSequence('*')
            ->push(['error' => 'slow down'], 429, ['Retry-After' => '120'])
            ->push(['error' => 'server'], 500);

        $throttled = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Failed, $throttled->outcome);
        $this->assertSame('rate_limited', $throttled->errorCode);
        $this->assertTrue($throttled->retryable);
        $this->assertSame(120, $throttled->retryAfterSeconds);

        $unavailable = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Failed, $unavailable->outcome);
        $this->assertSame('provider_unavailable', $unavailable->errorCode);
        $this->assertTrue($unavailable->retryable);
    }

    public function test_unknown_status_is_ambiguous_and_does_not_leak_provider_detail(): void
    {
        Log::spy();
        Http::fake([
            '*' => Http::response([
                'status' => 99,
                'statusDescription' => 'recipient +233240000001 secret test-client-secret',
            ], 200),
        ]);

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Ambiguous, $result->outcome);
        $this->assertSame('unknown_status', $result->errorCode);
        $this->assertStringNotContainsString('+233240000001', (string) $result->errorMessage);
        $this->assertStringNotContainsString('test-client-secret', (string) $result->errorMessage);
        Log::shouldNotHaveReceived('error');
        Log::shouldNotHaveReceived('warning');
    }

    public function test_connection_exception_is_ambiguous(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('Connection timed out.');
        });

        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Ambiguous, $result->outcome);
        $this->assertSame('connection_error', $result->errorCode);
        $this->assertStringNotContainsString('timed out', (string) $result->errorMessage);
    }

    public function test_missing_or_invalid_configuration_fails_closed_without_a_request(): void
    {
        config()->set('services.hubtel.sms', []);
        $result = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame(SmsSendOutcome::Failed, $result->outcome);
        $this->assertSame('provider_not_configured', $result->errorCode);
        Http::assertNothingSent();

        config()->set('services.hubtel.sms', [
            ...$this->validConfig(),
            'sender_id' => 'sender-name-too-long',
        ]);

        $invalidSender = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame('provider_not_configured', $invalidSender->errorCode);
        Http::assertNothingSent();

        config()->set('services.hubtel.sms', [
            ...$this->validConfig(),
            'base_url' => 'http://sms.hubtel.com',
        ]);

        $insecure = $this->provider()->send(new SmsMessage('+233240000001', 'Hello.'));

        $this->assertSame('provider_not_configured', $insecure->errorCode);
        Http::assertNothingSent();
    }

    public function test_status_lookup_maps_hubtel_delivery_states(): void
    {
        Http::fakeSequence('*')
            ->push(['messageId' => 'hubtel-1', 'status' => 'Delivered', 'content' => 'private body'], 200)
            ->push(['status' => 'Pending'], 200)
            ->push(['status' => 'Sent'], 200)
            ->push(['status' => 'Failed'], 200)
            ->push([], 404)
            ->push([], 500);

        $this->assertSame(SmsProviderStatus::Delivered, $this->provider()->lookupStatus('hubtel-1')?->status);

        foreach (['Pending' => SmsProviderStatus::Accepted, 'Sent' => SmsProviderStatus::Accepted, 'Failed' => SmsProviderStatus::Failed] as $hubtel => $expected) {
            $this->assertSame($expected, $this->provider()->lookupStatus('hubtel-1')?->status, $hubtel);
        }

        $this->assertNull($this->provider()->lookupStatus('missing'));
        $this->assertSame(SmsProviderStatus::Unknown, $this->provider()->lookupStatus('hubtel-1')?->status);
    }

    public function test_container_binds_hubtel_only_with_complete_configuration(): void
    {
        $this->app->forgetInstance(SmsProvider::class);
        $this->assertInstanceOf(HubtelSmsProvider::class, $this->app->make(SmsProvider::class));

        config()->set('services.hubtel.sms', []);
        $this->app->forgetInstance(SmsProvider::class);

        $this->assertInstanceOf(UnconfiguredSmsProvider::class, $this->app->make(SmsProvider::class));
    }

    /**
     * @return array{base_url: string, client_id: string, client_secret: string, sender_id: string, timeout: int, connect_timeout: int}
     */
    private function validConfig(): array
    {
        return [
            'base_url' => 'https://sms.hubtel.com',
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'sender_id' => 'ProFix',
            'timeout' => 10,
            'connect_timeout' => 5,
        ];
    }

    private function provider(): HubtelSmsProvider
    {
        return $this->app->make(HubtelSmsProvider::class);
    }
}
