<?php

namespace Tests\Feature;

use App\Audit\AuditLogger;
use App\Enums\MembershipRole;
use App\Invitations\InvitationIssuer;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\RepairTrackingToken;
use App\Models\SmsOutboxMessage;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Repairs\RepairIntakeResult;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class PrivacyLoggingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_sms_outbox_and_queued_job_payloads_do_not_store_plaintext_pii(): void
    {
        $fixtures = TenantFixtures::create();
        $result = $this->createRepair($fixtures, 'Privacy SMS Customer');
        $shop = $fixtures->shop('alpha');

        $message = app(TenantContext::class)->run(
            $shop->id,
            fn (): SmsOutboxMessage => SmsOutboxMessage::query()->sole(),
        );

        $raw = app(TenantContext::class)->run(
            $shop->id,
            fn (): object => DB::table('sms_outbox')->where('id', $message->id)->sole(),
        );

        $this->assertNotSame('', (string) $raw->recipient);
        $this->assertNotSame('', (string) $raw->payload);
        $this->assertStringNotContainsString('+233240000001', (string) $raw->recipient);
        $this->assertStringNotContainsString('Privacy SMS Customer', (string) $raw->payload);
        $this->assertStringNotContainsString('No power', (string) $raw->payload);
        $this->assertStringNotContainsString('/t/', (string) $raw->payload);

        $this->assertSame(
            ['template_key', 'shop_name', 'tracking_url'],
            array_keys($message->payload),
        );

        Queue::assertPushed(
            ProcessSmsOutboxMessage::class,
            fn (ProcessSmsOutboxMessage $job): bool => $job->shopId === $shop->id
                && $job->messageId === $message->id,
        );

        $job = Queue::pushed(ProcessSmsOutboxMessage::class)->first();
        $payload = serialize($job);

        $this->assertStringContainsString($shop->id, $payload);
        $this->assertStringNotContainsString('+233240000001', $payload);
        $this->assertStringNotContainsString('Privacy SMS Customer', $payload);
        $this->assertStringNotContainsString('No power', $payload);
        $this->assertStringNotContainsString('/s/alpha-repairs/t/', $payload);
        $this->assertStringNotContainsString('test-client-secret', $payload);
    }

    public function test_counter_tracking_and_invitation_responses_are_private_and_no_store(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $result = $this->createRepair($fixtures, 'Privacy Header Customer');
        $token = $this->currentToken($fixtures, $result);

        $session = $this->actingAs($owner)->getJson('/api/counter/v1/session')->assertOk();
        $this->assertPrivateNoStore($session->headers->get('cache-control'));
        $session->assertHeader('pragma', 'no-cache')->assertHeader('x-content-type-options', 'nosniff');

        $tracking = $this->get('/s/alpha-repairs/t/'.$token)->assertOk();
        $this->assertPrivateNoStore($tracking->headers->get('cache-control'));
        $tracking
            ->assertHeader('pragma', 'no-cache')
            ->assertHeader('referrer-policy', 'no-referrer')
            ->assertHeader('x-robots-tag', 'noindex, nofollow')
            ->assertHeader('x-content-type-options', 'nosniff');

        $issued = app(InvitationIssuer::class)->issue(
            $fixtures->shop('alpha'),
            MembershipRole::Owner,
            'privacy.invitee@example.test',
            $fixtures->user('platform_admin'),
        );

        $invitation = $this->get($issued->url())->assertOk();
        $this->assertPrivateNoStore($invitation->headers->get('cache-control'));
        $invitation->assertHeader('referrer-policy', 'no-referrer');
    }

    public function test_audit_summaries_redact_email_and_international_phone(): void
    {
        $fixtures = TenantFixtures::create();

        $event = app(AuditLogger::class)->record(
            action: 'repair.contact.updated',
            shop: $fixtures->shop('alpha'),
            targetType: 'repair',
            targetId: 'repair-123',
            summary: 'Contacted +14155550123 and privacy.customer@example.test about the repair.',
        );

        $summary = (string) $event->summary;

        $this->assertStringNotContainsString('+14155550123', $summary);
        $this->assertStringNotContainsString('privacy.customer@example.test', $summary);
        $this->assertStringContainsString('[REDACTED]', $summary);
    }

    private function assertPrivateNoStore(?string $cacheControl): void
    {
        $this->assertNotNull($cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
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
                    'model' => 'Privacy Demo',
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

    private function currentToken(TenantFixtureSet $fixtures, RepairIntakeResult $result): string
    {
        $shopId = $fixtures->shop('alpha')->id;

        return app(TenantContext::class)->run($shopId, function () use ($shopId, $result): string {
            $token = RepairTrackingToken::query()
                ->where('shop_id', $shopId)
                ->where('repair_id', $result->repair->id)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->sole();

            return app(TrackingTokenIssuer::class)->reveal($token);
        });
    }
}
