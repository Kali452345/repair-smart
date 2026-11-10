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
            'Synthetic failure for +233200000001 with token=super-secret',
            [
                'phone' => '+233200000001',
                'token' => 'super-secret',
                'complaint' => 'Cracked screen',
                'customer_name' => 'Synthetic Customer',
                'email' => 'customer@example.test',
                'safe' => 'kept',
                'exception' => new \RuntimeException('Synthetic exception for +233200000001 token=exception-secret'),
            ],
        );

        $record = $handler->getRecords()[0];

        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['phone']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['token']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['complaint']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['customer_name']);
        $this->assertSame(SensitiveDataRedactor::REDACTED, $record->context['email']);
        $this->assertSame('kept', $record->context['safe']);
        $this->assertStringNotContainsString('+233200000001', $record->message);
        $this->assertStringNotContainsString('super-secret', $record->message);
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
        $this->assertArrayNotHasKey('args', $record->context['exception']['trace'][0] ?? []);
    }
}
