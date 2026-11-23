<?php

namespace Tests\Feature;

use App\Jobs\RecordOperationsHeartbeat;
use App\Models\SmsOutboxMessage;
use App\Operations\DatabaseSafety;
use App\Operations\Heartbeats;
use App\Operations\OperationalHealth;
use App\Operations\ProductionPreflight;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class OperationsReadinessTest extends TestCase
{
    use DatabaseTransactions;

    private string $receipt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->receipt = sys_get_temp_dir().'/repair-smart-backup-'.Str::uuid7().'.json';
        config()->set('operations.backup_receipt', $this->receipt);
        config()->set('queue.default', 'database');
    }

    protected function tearDown(): void
    {
        File::delete($this->receipt);
        parent::tearDown();
    }

    private function checks(array $checks): array
    {
        return array_column($checks, null, 'name');
    }

    private function healthy(): void
    {
        file_put_contents($this->receipt, json_encode(['completed_at' => now()->utc()->format('Y-m-d\TH:i:s\Z')]));
        app(Heartbeats::class)->scheduler();
        app(Heartbeats::class)->worker(now()->timestamp);
    }

    public function test_restricted_runtime_and_forced_rls_are_verified_without_writes(): void
    {
        $checks = app(DatabaseSafety::class)->checks();
        $this->assertNotEmpty($checks);
        $this->assertNotContains(false, array_column($checks, 'passed'));
    }

    public function test_privileged_migrator_is_not_accepted_as_runtime(): void
    {
        $previous = DB::getDefaultConnection();
        try {
            DB::setDefaultConnection('pgsql_migration');
            $checks = $this->checks(app(DatabaseSafety::class)->checks());
            $this->assertFalse($checks['runtime_role']['passed']);
            $this->assertFalse($checks['tenant_rls']['passed']);
        } finally {
            DB::setDefaultConnection($previous);
        }
    }

    public function test_preflight_rejects_unsafe_config_without_printing_secrets(): void
    {
        config()->set([
            'app.debug' => true, 'app.url' => 'https://user:private-origin-secret@repair.example/path',
            'app.key' => 'private-key-marker', 'services.hubtel.sms.client_secret' => 'private-provider-marker',
            'services.bms.sms.api_key' => 'private-bms-key-marker',
            'database.connections.pgsql_migration.password' => 'private-migrator-marker',
            'mail.default' => 'log', 'session.secure' => false,
        ]);
        $checks = $this->checks(app(ProductionPreflight::class)->checks());
        foreach (['debug_disabled', 'https_origin', 'encryption_key', 'secure_session', 'runtime_secrets', 'transactional_mail'] as $name) {
            $this->assertFalse($checks[$name]['passed'], $name);
        }
        $encoded = json_encode($checks);
        foreach (['private-origin-secret', 'private-key-marker', 'private-provider-marker', 'private-bms-key-marker', 'private-migrator-marker'] as $secret) {
            $this->assertStringNotContainsString($secret, $encoded);
        }
        $this->artisan('ops:preflight', ['--json' => true])->expectsOutputToContain('"automated_checks_passed":false')->assertFailed();
    }

    public function test_preflight_accepts_safe_config_checks_but_does_not_claim_live_signoff(): void
    {
        config()->set([
            'app.debug' => false, 'app.url' => 'https://repair.example',
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'services.bms.sms.api_key' => 'synthetic-bms-key', 'services.bms.sms.sender_id' => 'ProFix',
            'services.sms_delivery_enabled' => true,
            'database.connections.pgsql_migration.password' => null, 'database.connections.pgsql_migration.url' => null,
            'mail.default' => 'smtp', 'session.secure' => true, 'session.driver' => 'database', 'cache.default' => 'database',
        ]);
        $checks = $this->checks(app(ProductionPreflight::class)->checks());
        foreach (['debug_disabled', 'https_origin', 'encryption_key', 'secure_session', 'runtime_secrets', 'transactional_mail', 'sms_delivery', 'persistent_services', 'migrations_current'] as $name) {
            $this->assertTrue($checks[$name]['passed'], $name);
        }
    }

    public function test_missing_stale_and_future_heartbeats_fail_closed(): void
    {
        $checks = $this->checks(app(Heartbeats::class)->checks());
        $this->assertFalse($checks['scheduler_heartbeat']['passed']);
        $this->assertFalse($checks['worker_heartbeat']['passed']);
        Cache::put(Heartbeats::SCHEDULER, now()->addMinute()->timestamp);
        app(Heartbeats::class)->worker(now()->subMinutes(10)->timestamp);
        $checks = $this->checks(app(Heartbeats::class)->checks());
        $this->assertFalse($checks['scheduler_heartbeat']['passed']);
        $this->assertFalse($checks['worker_heartbeat']['passed'], 'A newly completed old probe must not hide queue lag.');
    }

    public function test_heartbeat_command_queues_only_one_probe_during_an_outage(): void
    {
        $this->artisan('ops:heartbeat')->assertSuccessful();
        $this->artisan('ops:heartbeat')->assertSuccessful();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertTrue($this->checks(app(Heartbeats::class)->checks())['scheduler_heartbeat']['passed']);
        $this->assertFalse($this->checks(app(Heartbeats::class)->checks())['worker_heartbeat']['passed']);
        (new RecordOperationsHeartbeat(now()->timestamp))->handle(app(Heartbeats::class));
        $this->assertTrue($this->checks(app(Heartbeats::class)->checks())['worker_heartbeat']['passed']);
    }

    public function test_queue_lag_checks_only_due_jobs_and_does_not_read_payloads(): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default', 'payload' => 'sensitive-payload-marker', 'attempts' => 0, 'reserved_at' => null,
            'available_at' => now()->subMinutes(10)->timestamp, 'created_at' => now()->subMinutes(10)->timestamp,
        ]);
        $checks = $this->checks(app(OperationalHealth::class)->checks());
        $this->assertFalse($checks['queue_lag']['passed']);
        $this->assertSame(1, $checks['queue_lag']['metrics']['due_jobs']);
        $this->assertStringNotContainsString('sensitive-payload-marker', json_encode($checks));
        DB::table('jobs')->update(['available_at' => now()->addHour()->timestamp]);
        $this->assertTrue($this->checks(app(OperationalHealth::class)->checks())['queue_lag']['passed']);
    }

    public function test_sms_aggregate_spans_shops_under_rls_and_never_exposes_records(): void
    {
        $fixtures = TenantFixtures::create();
        foreach (['alpha', 'beta'] as $key) {
            $owner = $fixtures->user($key.'_owner');
            $intake = app(IntakeValidator::class)->validate(
                $fixtures->shop($key), $fixtures->branch($key.'_main'), [
                    'customer' => ['name' => 'Private Name Marker', 'phone' => '+233240000001'],
                    'device' => ['device_type' => 'phone', 'make' => 'Example', 'model' => 'Demo'],
                    'complaint' => 'Private fault marker', 'sms_opt_in' => true,
                ], $owner,
            );
            $repair = app(CreateRepair::class)->handle($intake, $owner)->repair;
            app(TenantContext::class)->run($fixtures->shop($key)->id, function () use ($repair, $key): void {
                SmsOutboxMessage::query()->where('repair_id', $repair->id)->update([
                    'created_at' => now()->subMinutes(20),
                    'state' => $key === 'alpha' ? 'pending' : 'ambiguous',
                ]);
            });
        }
        $checks = $this->checks(app(OperationalHealth::class)->checks());
        $this->assertFalse($checks['sms_backlog']['passed']);
        $this->assertSame(1, $checks['sms_backlog']['metrics']['due_count']);
        $this->assertFalse($checks['sms_ambiguous']['passed']);
        $this->assertSame(1, $checks['sms_ambiguous']['metrics']['count']);
        foreach (['Private Name Marker', 'Private fault marker', '+233240000001', $fixtures->shop('alpha')->id] as $private) {
            $this->assertStringNotContainsString($private, json_encode($checks));
        }
        $this->assertNull(app(TenantContext::class)->shopId());
        $this->assertSame(0, DB::table('sms_outbox')->count());
    }

    public function test_backup_receipt_missing_stale_malformed_and_future_all_fail(): void
    {
        foreach ([null, '{invalid', json_encode(['completed_at' => now()->subDays(2)->toIso8601ZuluString()]), json_encode(['completed_at' => now()->addHour()->toIso8601ZuluString()])] as $receipt) {
            if ($receipt !== null) {
                file_put_contents($this->receipt, $receipt);
            }
            $this->assertFalse($this->checks(app(OperationalHealth::class)->checks())['backup_age']['passed']);
        }
    }

    public function test_healthy_checks_and_forced_alert_use_exit_codes(): void
    {
        $this->healthy();
        $this->artisan('ops:health', ['--json' => true])->expectsOutputToContain('"automated_checks_passed":true')->assertSuccessful();
        $this->artisan('ops:health', ['--json' => true, '--test-alert' => true])->expectsOutputToContain('operator_test_alert')->assertFailed();
        config()->set('services.sms_delivery_enabled', false);
        $this->assertFalse($this->checks(app(OperationalHealth::class)->checks())['sms_delivery_enabled']['passed']);
        config()->set('operations.minimum_free_bytes', PHP_INT_MAX);
        $this->assertFalse($this->checks(app(OperationalHealth::class)->checks())['storage']['passed']);
    }
}
