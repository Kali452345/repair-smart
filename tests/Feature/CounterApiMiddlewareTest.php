<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class CounterApiMiddlewareTest extends TestCase
{
    use DatabaseTransactions;

    private const COMMAND_URL = '/api/counter/v1/shops/alpha-repairs/branches/0199f0a0-0000-7000-8000-000000000001/commands';

    public function test_missing_json_acceptance_returns_documented_json_error(): void
    {
        $fixtures = TenantFixtures::create();

        $response = $this->actingAs($fixtures->user('alpha_owner'))
            ->get('/api/counter/v1/session', [
                'Accept' => 'text/html',
            ]);

        $response
            ->assertStatus(406)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('error.code', 'NOT_ACCEPTABLE')
            ->assertJsonPath('error.fields', []);

        $this->assertCounterHeaders($response);
    }

    public function test_anonymous_or_expired_session_gets_json_401(): void
    {
        $this->getJson('/api/counter/v1/session')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'));
        $this->flushSession();
        app('auth')->forgetGuards();

        $this->getJson('/api/counter/v1/session')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_cross_origin_requests_are_rejected(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson('/api/counter/v1/session', [
                'Origin' => 'https://evil.example',
            ])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'CROSS_ORIGIN_REQUEST');

        $this->actingAs($fixtures->user('alpha_owner'))
            ->postJson(self::COMMAND_URL, [], [
                'Origin' => 'https://evil.example',
            ])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'CROSS_ORIGIN_REQUEST');

        $this->actingAs($fixtures->user('alpha_owner'))
            ->postJson(self::COMMAND_URL, [], [
                'Sec-Fetch-Site' => 'cross-site',
            ])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'CROSS_ORIGIN_REQUEST');
    }

    public function test_unsafe_requests_require_origin_and_json_content_type(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'))
            ->postJson(self::COMMAND_URL, [])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'CROSS_ORIGIN_REQUEST');

        $this->actingAs($fixtures->user('alpha_owner'))
            ->call(
                'POST',
                self::COMMAND_URL,
                [],
                [],
                [],
                [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_ORIGIN' => $this->origin(),
                    'CONTENT_TYPE' => 'text/plain',
                ],
                json_encode(['op_id' => 'synthetic']),
            )
            ->assertStatus(415)
            ->assertJsonPath('error.code', 'UNSUPPORTED_MEDIA_TYPE');
    }

    public function test_oversized_command_body_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'))
            ->postJson(self::COMMAND_URL, [
                'padding' => str_repeat('x', 9000),
            ], [
                'Origin' => $this->origin(),
            ])
            ->assertStatus(413)
            ->assertJsonPath('error.code', 'PAYLOAD_TOO_LARGE');
    }

    public function test_authenticated_same_origin_requests_reach_controllers(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/session', [
                'Origin' => $this->origin(),
            ])
            ->assertOk()
            ->assertJsonPath('user.id', $owner->id)
            ->assertJsonStructure(['user' => ['id', 'name', 'is_platform_admin'], 'csrf_token', 'shops']);

        $this->actingAs($owner)
            ->postJson(self::COMMAND_URL, [], [
                'Origin' => $this->origin(),
            ])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'INVALID_JSON');
    }

    public function test_request_id_is_returned_on_success_and_errors(): void
    {
        $fixtures = TenantFixtures::create();

        $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson('/api/counter/v1/session', [
                'X-Request-ID' => 'counter-request-123',
            ])
            ->assertOk()
            ->assertHeader('X-Request-ID', 'counter-request-123');

        $this->actingAs($fixtures->user('alpha_owner'))
            ->getJson('/api/counter/v1/session', [
                'X-Request-ID' => 'counter-error-456',
                'Accept' => 'text/html',
            ])
            ->assertStatus(406)
            ->assertHeader('X-Request-ID', 'counter-error-456');
    }

    private function assertCounterHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Pragma', 'no-cache');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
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
