<?php

namespace Tests\Feature;

use App\Logging\RedactSensitiveData;
use App\Logging\SensitiveDataRedactor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Monolog\Handler\TestHandler;
use Tests\TestCase;

class RequestIdAndRedactionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_incoming_request_id_is_preserved_and_available_in_context(): void
    {
        Route::middleware('web')->get('/_test/request-id', fn () => response()->json([
            'request_id' => Context::get('request_id'),
        ]));

        $response = $this->get('/_test/request-id', [
            'X-Request-ID' => 'client-request-123',
        ]);

        $response
            ->assertOk()
            ->assertHeader('X-Request-ID', 'client-request-123')
            ->assertJson(['request_id' => 'client-request-123']);

        $this->assertNull(Context::get('request_id'));
    }

    public function test_invalid_or_missing_request_id_is_replaced_with_a_bounded_id(): void
    {
        $response = $this->get('/login', [
            'X-Request-ID' => 'bad id with spaces',
        ]);

        $response->assertOk();

        $requestId = (string) $response->headers->get('X-Request-ID');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $requestId);
        $this->assertLessThanOrEqual(64, strlen($requestId));
    }

    public function test_exception_response_and_report_keep_the_request_id(): void
    {
        Log::spy();

        Route::middleware('web')->get('/_test/exception', function (): void {
            throw new \RuntimeException('Synthetic exception for +233200000001 token=exception-secret');
        });

        $this->get('/_test/exception', [
            'X-Request-ID' => 'exception-request-123',
        ])
            ->assertStatus(500)
            ->assertHeader('X-Request-ID', 'exception-request-123');

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context): bool => ($context['request_id'] ?? null) === 'exception-request-123')
            ->atLeast()
            ->once();
    }

    public function test_log_context_and_message_are_redacted_before_writing(): void
    {
        config([
            'logging.channels.ondemand' => [
                'tap' => [RedactSensitiveData::class],
            ],
        ]);

        $logger = Log::build([
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => 'debug',
        ]);
        $handler = $logger->getLogger()->getHandlers()[0];

        $this->assertInstanceOf(TestHandler::class, $handler);

        $logger->error(
            'Synthetic failure for +233200000001 / +14155550123 customer@example.test '
                .'session_id=session-secret csrf_token=csrf-secret token=super-secret',
            [
                'phone' => '+233200000001',
                'international_phone' => '+14155550123',
                'token' => 'super-secret',
                'session_id' => 'session-secret',
                'csrf_token' => 'csrf-secret',
                'complaint' => 'Cracked screen',
                'customer_name' => 'Synthetic Customer',
                'email' => 'customer@example.test',
                'safe' => 'kept',
                'exception' => new \RuntimeException(
                    'Synthetic exception for +233200000001 +14155550123 customer@example.test '
                        .'token=exception-secret session_id=session-secret',
                ),
            ],
        );

        $record = $handler->getRecords()[0];

        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['phone']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['token']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['complaint']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['customer_name']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['email']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['international_phone']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['session_id']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['csrf_token']);
        $this->assertSame('kept', $record->context['safe']);
        $this->assertStringNotContainsString('+233200000001', $record->message);
        $this->assertStringNotContainsString('super-secret', $record->message);
        $this->assertStringNotContainsString('+14155550123', $record->message);
        $this->assertStringNotContainsString('customer@example.test', $record->message);
        $this->assertStringNotContainsString('session-secret', $record->message);
        $this->assertStringNotContainsString('csrf-secret', $record->message);
        $this->assertStringContainsString('[REDACTED]', $record->message);

        $redactedUrl = (new SensitiveDataRedactor)->redactString(
            'https://shop.example/api/counter/v1/shops/alpha/branches/1/lookup?mode=customer&q=John%20Doe',
        );
        $this->assertStringNotContainsString('John%20Doe', $redactedUrl);
        $this->assertStringContainsString('mode=customer', $redactedUrl);
        $this->assertStringContainsString('q=[REDACTED]', $redactedUrl);

        $token = str_repeat('a', 32);
        $trackingUrl = (new SensitiveDataRedactor)->redactString(
            'https://shop.example/s/alpha-repairs/t/'.$token,
        );
        $this->assertStringNotContainsString($token, $trackingUrl);
        $this->assertStringContainsString('/s/alpha-repairs/t/[REDACTED]', $trackingUrl);

        $inviteUrl = (new SensitiveDataRedactor)->redactString(
            'https://shop.example/invite/'.str_repeat('B', 43),
        );
        $this->assertStringNotContainsString(str_repeat('B', 43), $inviteUrl);
        $this->assertStringContainsString('/invite/[REDACTED]', $inviteUrl);

        $this->assertIsArray($record->context['exception']);
        $this->assertStringNotContainsString('+233200000001', $record->context['exception']['message']);
        $this->assertStringNotContainsString('exception-secret', $record->context['exception']['message']);
        $this->assertStringNotContainsString('+14155550123', $record->context['exception']['message']);
        $this->assertStringNotContainsString('customer@example.test', $record->context['exception']['message']);
        $this->assertArrayNotHasKey('args', $record->context['exception']['trace'][0] ?? []);
    }

    public function test_production_like_access_log_lines_redact_tokens_searches_and_invitations(): void
    {
        config([
            'logging.channels.ondemand' => [
                'tap' => [RedactSensitiveData::class],
            ],
        ]);

        $logger = Log::build([
            'driver' => 'monolog',
            'handler' => TestHandler::class,
            'level' => 'debug',
        ]);
        $handler = $logger->getLogger()->getHandlers()[0];

        $this->assertInstanceOf(TestHandler::class, $handler);

        $trackingToken = str_repeat('a', 32);
        $invitationToken = str_repeat('B', 43);

        $logger->info('production access line', [
            'method' => 'GET',
            'url' => 'https://shop.example/s/alpha-repairs/t/'.$trackingToken.'?q=John%20Doe',
            'invite' => 'https://shop.example/invite/'.$invitationToken,
            'referer' => 'https://shop.example/account?search=customer@example.test',
            'remote_addr' => '203.0.113.10',
        ]);

        $record = $handler->getRecords()[0];
        $encoded = json_encode($record->context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->assertStringNotContainsString($trackingToken, $encoded);
        $this->assertStringNotContainsString($invitationToken, $encoded);
        $this->assertStringNotContainsString('John%20Doe', $encoded);
        $this->assertStringNotContainsString('customer@example.test', $encoded);
        $this->assertStringContainsString('/s/alpha-repairs/t/[REDACTED]', $encoded);
        $this->assertStringContainsString('/invite/[REDACTED]', $encoded);
        $this->assertStringContainsString('q=[REDACTED]', $encoded);
        $this->assertStringContainsString('search=[REDACTED]', $encoded);
        $this->assertSame('203.0.113.10', $record->context['remote_addr']);
    }
}
