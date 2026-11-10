<?php

namespace Tests\Feature;

use App\Audit\AuditLogger;
use App\Models\AuditEvent;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_successful_administrative_change_is_recorded_safely(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $alphaMain = $fixtures->branch('alpha_main');
        $alphaOwner = $fixtures->user('alpha_owner');

        Context::add('request_id', 'request-abc-123');

        $event = app(AuditLogger::class)->record(
            action: 'shop.branding.updated',
            shop: $alpha,
            branch: $alphaMain,
            actor: $alphaOwner,
            targetType: 'shop',
            targetId: $alpha->id,
            changedFields: ['name', 'brand_color'],
            summary: 'Updated shop branding.',
        );

        $this->assertSame('shop.branding.updated', $event->action);
        $this->assertSame($alpha->id, $event->shop_id);
        $this->assertSame($alphaMain->id, $event->branch_id);
        $this->assertSame($alphaOwner->id, $event->actor_user_id);
        $this->assertSame('shop', $event->target_type);
        $this->assertSame($alpha->id, $event->target_id);
        $this->assertSame(['name', 'brand_color'], $event->changed_fields);
        $this->assertSame('Updated shop branding.', $event->summary);
        $this->assertSame('request-abc-123', $event->request_id);
        $this->assertNotNull($event->created_at);

        $this->assertDatabaseHas('audit_events', [
            'id' => $event->id,
            'shop_id' => $alpha->id,
            'branch_id' => $alphaMain->id,
            'actor_user_id' => $alphaOwner->id,
            'action' => 'shop.branding.updated',
            'request_id' => 'request-abc-123',
        ]);
    }

    public function test_synthetic_denied_action_produces_safe_diagnostics(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $alphaAnnex = $fixtures->branch('alpha_annex');
        $desk = $fixtures->user('alpha_main_desk');

        $this->assertFalse(Gate::forUser($desk)->allows('operate', $alphaAnnex));

        Context::add('request_id', 'denied-request-456');

        $event = app(AuditLogger::class)->record(
            action: 'authorization.denied',
            shop: $alpha,
            branch: $alphaAnnex,
            actor: $desk,
            targetType: 'branch',
            targetId: $alphaAnnex->id,
            summary: 'Denied branch access.',
        );

        $this->assertSame('authorization.denied', $event->action);
        $this->assertSame($alpha->id, $event->shop_id);
        $this->assertSame($alphaAnnex->id, $event->branch_id);
        $this->assertSame($desk->id, $event->actor_user_id);
        $this->assertSame('branch', $event->target_type);
        $this->assertSame($alphaAnnex->id, $event->target_id);
        $this->assertSame('Denied branch access.', $event->summary);
        $this->assertSame('denied-request-456', $event->request_id);
    }

    public function test_audit_summary_redacts_sensitive_values(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');

        $event = app(AuditLogger::class)->record(
            action: 'repair.note.updated',
            shop: $alpha,
            targetType: 'repair',
            targetId: 'repair-123',
            summary: 'Called +233200000001 with token=super-secret-12345',
        );

        $this->assertStringNotContainsString('+233200000001', (string) $event->summary);
        $this->assertStringNotContainsString('super-secret-12345', (string) $event->summary);
        $this->assertStringContainsString('[REDACTED]', (string) $event->summary);
    }

    public function test_audit_rejects_a_branch_from_another_shop(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $betaMain = $fixtures->branch('beta_main');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The audit branch must belong to the audit shop.');

        app(AuditLogger::class)->record(
            action: 'branch.updated',
            shop: $alpha,
            branch: $betaMain,
            summary: 'Cross-shop audit branch.',
        );
    }

    public function test_audit_event_uses_the_middleware_request_id(): void
    {
        $fixtures = TenantFixtures::create();

        Route::middleware('web')->get('/_test/audit-request-id', function () use ($fixtures) {
            $event = app(AuditLogger::class)->record(
                action: 'shop.viewed',
                shop: $fixtures->shop('alpha'),
                summary: 'Viewed shop.',
            );

            return response()->json(['request_id' => $event->request_id]);
        });

        $this->get('/_test/audit-request-id', [
            'X-Request-ID' => 'audit-request-789',
        ])->assertOk()->assertJson(['request_id' => 'audit-request-789']);

        $this->assertDatabaseHas('audit_events', [
            'action' => 'shop.viewed',
            'request_id' => 'audit-request-789',
        ]);
    }

    public function test_audit_event_is_written_inside_tenant_context(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');

        $event = app(TenantContext::class)->run(
            $alpha->id,
            fn () => app(AuditLogger::class)->record(
                action: 'branch.created',
                shop: $alpha,
                branch: $fixtures->branch('alpha_main'),
                summary: 'Created a branch.',
            ),
        );

        $this->assertInstanceOf(AuditEvent::class, $event);
        $this->assertSame($alpha->id, $event->shop_id);
        $this->assertNull($event->request_id);
    }
}
