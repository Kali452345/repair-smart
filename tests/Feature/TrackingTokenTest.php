<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\Repair;
use App\Models\RepairTrackingToken;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use App\Tracking\TrackingTokenResolver;
use App\Tracking\TrackingTokens;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class TrackingTokenTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_intake_issues_a_url_safe_token_with_digest_and_encrypted_form(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Token Customer');
        $shop = $fixtures->shop('alpha');

        [$model, $token] = app(TenantContext::class)->run($shop->id, function () use ($result): array {
            $model = RepairTrackingToken::query()
                ->where('repair_id', $result->repair->id)
                ->sole();

            return [$model, app(TrackingTokenIssuer::class)->reveal($model)];
        });

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{32}$/', $token);
        $this->assertSame(64, strlen($model->token_digest));
        $this->assertSame(TrackingTokens::digest($token), $model->token_digest);
        $this->assertNotSame($token, $model->token_ciphertext);
        $this->assertStringNotContainsString($token, $model->token_ciphertext);
        $this->assertTrue($model->isCurrent());
        $this->assertArrayNotHasKey('token_ciphertext', $model->toArray());
        $this->assertArrayNotHasKey('token', $model->toArray());

        $resolver = app(TrackingTokenResolver::class);

        $this->assertTrue($resolver->resolve($shop, $token)->is($model));
        $this->assertNull($resolver->resolve($shop, TrackingTokens::generate()));
        $this->assertNull($resolver->resolve($fixtures->shop('beta'), $token));
        $this->assertNull($resolver->resolve($shop, 'not-a-token'));

        $audit = AuditEvent::query()->where('action', 'tracking.token.issued')->sole();

        $this->assertSame($result->repair->id, $audit->target_id);
        $this->assertStringNotContainsString($token, (string) $audit->summary);
        $this->assertStringNotContainsString($token, json_encode($audit->changed_fields));
    }

    public function test_failed_intake_leaves_no_tracking_token(): void
    {
        $fixtures = TenantFixtures::create();
        $shop = $fixtures->shop('alpha');

        $input = [
            'customer' => ['name' => 'No Token Customer', 'phone' => null],
            'device' => [
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Demo 1',
                'lock_state' => 'unknown',
            ],
            'complaint' => 'Will not charge',
            'condition_note' => null,
            'sms_opt_in' => true,
        ];

        try {
            $intake = app(IntakeValidator::class)->validate(
                $shop,
                $fixtures->branch('alpha_main'),
                $input,
                $fixtures->user('alpha_owner'),
            );
            app(CreateRepair::class)->handle($intake, $fixtures->user('alpha_owner'));
            $this->fail('Expected the SMS recipient validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sms_opt_in', $exception->errors());
        }

        app(TenantContext::class)->run($shop->id, function (): void {
            $this->assertSame(0, Repair::query()->count());
            $this->assertSame(0, RepairTrackingToken::query()->count());
        });

        $this->assertSame(0, AuditEvent::query()->where('action', 'tracking.token.issued')->count());
    }

    public function test_outer_rollback_removes_the_tracking_token_and_audit(): void
    {
        $fixtures = TenantFixtures::create();
        $shop = $fixtures->shop('alpha');

        try {
            DB::transaction(function () use ($fixtures): void {
                $this->createRepair($fixtures, 'Rollback Token Customer');

                throw new RuntimeException('Forced after-intake rollback.');
            });

            $this->fail('Expected the forced rollback to throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced after-intake rollback.', $exception->getMessage());
        }

        app(TenantContext::class)->run($shop->id, function (): void {
            $this->assertSame(0, Repair::query()->count());
            $this->assertSame(0, RepairTrackingToken::query()->count());
        });

        $this->assertSame(0, AuditEvent::query()->where('action', 'tracking.token.issued')->count());
    }

    public function test_a_repair_cannot_have_two_current_tokens(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Single Token Customer');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The repair already has a current tracking token.');

        app(TrackingTokenIssuer::class)->issue($result->repair, $fixtures->user('alpha_owner'));
    }

    public function test_command_receipt_does_not_expose_the_token_or_digest(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');

        $response = $this->actingAs($owner)->postJson(
            '/api/counter/v1/shops/alpha-repairs/branches/'.$fixtures->branch('alpha_main')->id.'/commands',
            [
                'op_id' => (string) Str::uuid7(),
                'type' => 'intake',
                'repair_id' => (string) Str::uuid7(),
                'expected_version' => null,
                'data' => [
                    'customer' => ['name' => 'Receipt Token Customer', 'phone' => '0240000001'],
                    'device' => [
                        'type' => 'phone',
                        'brand' => 'Example',
                        'model' => 'Demo 1',
                        'lock_state' => 'unknown',
                    ],
                    'complaint' => 'Will not charge',
                    'condition_note' => null,
                    'sms_opt_in' => false,
                ],
            ],
            ['Origin' => $this->origin()],
        )->assertOk();

        $this->assertSame(
            ['accepted_at', 'op_id', 'reference', 'repair_id', 'version'],
            collect(array_keys($response->json()))->sort()->values()->all(),
        );
        $this->assertStringNotContainsString('token', strtolower((string) $response->getContent()));
        $this->assertStringNotContainsString('digest', strtolower((string) $response->getContent()));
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
                    'model' => 'Demo 1',
                    'lock_state' => 'unknown',
                ],
                'complaint' => 'Will not charge',
                'condition_note' => null,
                'sms_opt_in' => false,
            ],
            actor: $actor,
        );

        return app(CreateRepair::class)->handle($intake, $actor);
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
