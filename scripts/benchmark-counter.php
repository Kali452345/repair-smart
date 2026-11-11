<?php

/**
 * Counter data/queue benchmark.
 *
 * Usage:
 *   DB_DATABASE=repair_smart_test php scripts/benchmark-counter.php [sessions] [iterations] [repairs]
 *
 * Refuses to run unless the database name ends in _test or _bench. The script
 * creates a committed synthetic shop, forks staff sessions, writes per-session
 * latency JSON files, aggregates results, measures SMS worker throughput, and
 * removes every row it created.
 */

use App\Counter\CounterCommandHandler;
use App\Counter\CounterCommandValidator;
use App\Counter\CounterFeed;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\Shop;
use App\Models\User;
use App\Repairs\RepairLookup;
use App\Shops\DefaultRepairStatuses;
use App\Sms\SmsDeliveryService;
use App\Sms\SmsEligibility;
use App\Sms\SmsMessage;
use App\Sms\SmsProvider;
use App\Sms\SmsSendResult;
use App\Sms\SmsStatusResult;
use App\Sms\SmsTemplates;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

$sessions = max(1, (int) ($argv[1] ?? 30));
$iterations = max(1, (int) ($argv[2] ?? 5));
$repairCount = max($sessions, (int) ($argv[3] ?? 100));

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.pgsql.database');

if (! str_ends_with($database, '_test') && ! str_ends_with($database, '_bench')) {
    fwrite(STDERR, "Refusing to benchmark [{$database}]. The database name must end in _test or _bench.\n");
    exit(1);
}

Queue::fake();

$migrator = DB::connection('pgsql_migration');
$shopId = Str::uuid7()->toString();
$branchId = Str::uuid7()->toString();
$ownerId = 0;
$staffIds = [];
$tmpPrefix = rtrim(sys_get_temp_dir(), '/').'/repair-smart-bench-'.Str::lower(Str::random(8));
$now = now();
$cleanup = function () use (
    $migrator,
    $shopId,
    &$ownerId,
    &$staffIds,
): void {
    $migrator->selectOne("select set_config('app.shop_id', ?, false)", [$shopId]);

    foreach ([
        'audit_events',
        'counter_operations',
        'repair_changes',
        'sms_outbox',
        'repair_tracking_tokens',
        'repair_status_events',
        'repairs',
        'devices',
        'customers',
        'shop_settings',
        'repair_statuses',
        'membership_branch_grants',
        'shop_memberships',
        'branches',
    ] as $table) {
        $migrator->table($table)->where('shop_id', $shopId)->delete();
    }

    $migrator->table('shops')->where('id', $shopId)->delete();

    $userIds = array_filter(array_merge([$ownerId], $staffIds));

    if ($userIds !== []) {
        $migrator->table('users')->whereIn('id', $userIds)->delete();
    }

    $migrator->selectOne("select set_config('app.shop_id', '', false)");
};

try {
    // Seed the synthetic shop.
    $migrator->table('shops')->insert([
        'id' => $shopId,
        'slug' => 'bench-shop-'.Str::lower(Str::random(8)),
        'name' => 'Benchmark Repairs',
        'enabled' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $migrator->selectOne("select set_config('app.shop_id', ?, false)", [$shopId]);

    $migrator->table('branches')->insert([
        'id' => $branchId,
        'shop_id' => $shopId,
        'name' => 'Benchmark Main',
        'active' => true,
        'next_display_number' => $repairCount + 2,
        'change_cursor' => $repairCount,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $migrator->table('shop_settings')->insert([
        'id' => Str::uuid7()->toString(),
        'shop_id' => $shopId,
        'brand_color' => '#0F766E',
        'collection_sms_enabled' => true,
        'revision' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    foreach (DefaultRepairStatuses::STATUSES as $status) {
        $migrator->table('repair_statuses')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $shopId,
            ...$status,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $ownerId = (int) $migrator->table('users')->insertGetId([
        'name' => 'Benchmark Owner',
        'email' => 'benchmark-owner-'.Str::lower(Str::random(8)).'@example.test',
        'email_verified_at' => $now,
        'password' => Hash::make('benchmark-password-123'),
        'enabled' => true,
        'is_platform_admin' => false,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $ownerMembershipId = Str::uuid7()->toString();
    $migrator->table('shop_memberships')->insert([
        'id' => $ownerMembershipId,
        'shop_id' => $shopId,
        'user_id' => $ownerId,
        'role' => 'owner',
        'enabled' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    for ($index = 0; $index < $sessions; $index++) {
        $staffId = (int) $migrator->table('users')->insertGetId([
            'name' => 'Benchmark Staff '.$index,
            'email' => 'benchmark-staff-'.$index.'-'.Str::lower(Str::random(6)).'@example.test',
            'email_verified_at' => $now,
            'password' => Hash::make('benchmark-password-123'),
            'enabled' => true,
            'is_platform_admin' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $staffIds[] = $staffId;
        $membershipId = Str::uuid7()->toString();
        $migrator->table('shop_memberships')->insert([
            'id' => $membershipId,
            'shop_id' => $shopId,
            'user_id' => $staffId,
            'role' => 'front_desk',
            'enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $migrator->table('membership_branch_grants')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $shopId,
            'membership_id' => $membershipId,
            'branch_id' => $branchId,
            'enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    // Bulk-seed the branch working set: 100 active repairs by default.
    for ($index = 0; $index < $repairCount; $index++) {
        $customerId = Str::uuid7()->toString();
        $deviceId = Str::uuid7()->toString();
        $repairId = Str::uuid7()->toString();
        $displayNumber = $index + 2;
        $reference = 'RS-'.str_pad((string) $displayNumber, 6, '0', STR_PAD_LEFT);

        $migrator->table('customers')->insert([
            'id' => $customerId,
            'shop_id' => $shopId,
            'name' => 'Benchmark Customer '.$index,
            'phone' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $migrator->table('devices')->insert([
            'id' => $deviceId,
            'shop_id' => $shopId,
            'customer_id' => $customerId,
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Benchmark '.$index,
            'lock_state' => 'unknown',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $migrator->table('repairs')->insert([
            'id' => $repairId,
            'shop_id' => $shopId,
            'branch_id' => $branchId,
            'customer_id' => $customerId,
            'device_id' => $deviceId,
            'display_number' => $displayNumber,
            'status_key' => 'received',
            'version' => 1,
            'complaint' => 'Benchmark complaint',
            'condition_note' => null,
            'sms_opt_in' => false,
            'sms_recipient_phone' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $migrator->table('repair_status_events')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $shopId,
            'branch_id' => $branchId,
            'repair_id' => $repairId,
            'repair_version' => 1,
            'from_status' => null,
            'to_status' => 'received',
            'public_label' => 'Received',
            'actor_user_id' => $ownerId,
            'created_at' => $now,
        ]);
        $migrator->table('repair_changes')->insert([
            'id' => Str::uuid7()->toString(),
            'shop_id' => $shopId,
            'branch_id' => $branchId,
            'seq' => $index + 1,
            'kind' => 'upsert',
            'repair_id' => $repairId,
            'repair_version' => 1,
            'projection' => json_encode([
                'repair_id' => $repairId,
                'reference' => $reference,
                'status' => 'received',
                'version' => 1,
                'device_summary' => 'Example Benchmark '.$index,
                'updated_at' => $now->toIso8601String(),
            ], JSON_THROW_ON_ERROR),
            'created_at' => $now,
        ]);
    }

    $startedAt = hrtime(true);
    $children = [];

    for ($index = 0; $index < $sessions; $index++) {
        $pid = pcntl_fork();

        if ($pid === -1) {
            throw new RuntimeException('Could not fork a benchmark session.');
        }

        if ($pid === 0) {
            $file = $tmpPrefix.'-'.$index.'.json';
            $result = ['timings' => [], 'errors' => []];

            try {
                DB::purge();
                $actor = User::query()->whereKey($staffIds[$index])->sole();
                $shop = Shop::query()->whereKey($shopId)->sole();
                $branch = app(TenantContext::class)->run(
                    $shopId,
                    fn (): Branch => Branch::query()->whereKey($branchId)->sole(),
                );
                $feed = app(CounterFeed::class);
                $lookup = app(RepairLookup::class);
                $validator = app(CounterCommandValidator::class);
                $handler = app(CounterCommandHandler::class);

                for ($iteration = 0; $iteration < $iterations; $iteration++) {
                    $t = hrtime(true);
                    $feed->bootstrap($actor, $shop, $branchId);
                    $result['timings']['bootstrap'][] = (hrtime(true) - $t) / 1e6;

                    $t = hrtime(true);
                    $feed->changes($actor, $shop, $branchId, 0);
                    $result['timings']['changes'][] = (hrtime(true) - $t) / 1e6;

                    $t = hrtime(true);
                    $lookup->repairs($actor, $shop, $branch, 'RS-000001');
                    $result['timings']['lookup'][] = (hrtime(true) - $t) / 1e6;
                }

                $t = hrtime(true);
                $command = $validator->validate([
                    'op_id' => Str::uuid7()->toString(),
                    'type' => 'intake',
                    'repair_id' => Str::uuid7()->toString(),
                    'expected_version' => null,
                    'data' => [
                        'customer' => ['name' => 'Bench Intake '.$index, 'phone' => '0240000001'],
                        'device' => [
                            'type' => 'phone',
                            'brand' => 'Example',
                            'model' => 'Bench Intake',
                            'lock_state' => 'unknown',
                        ],
                        'complaint' => 'Bench intake',
                        'condition_note' => null,
                        'sms_opt_in' => true,
                    ],
                ]);
                $handler->handle($actor, $shop, $branchId, $command);
                $result['timings']['intake'][] = (hrtime(true) - $t) / 1e6;

                $repair = app(TenantContext::class)->run(
                    $shopId,
                    fn (): Repair => Repair::query()
                        ->where('shop_id', $shopId)
                        ->where('branch_id', $branchId)
                        ->where('display_number', $index + 2)
                        ->sole(),
                );

                $t = hrtime(true);
                $command = $validator->validate([
                    'op_id' => Str::uuid7()->toString(),
                    'type' => 'set_status',
                    'repair_id' => $repair->id,
                    'expected_version' => 1,
                    'data' => ['status' => 'in_progress'],
                ]);
                $handler->handle($actor, $shop, $branchId, $command);
                $result['timings']['status'][] = (hrtime(true) - $t) / 1e6;
            } catch (Throwable $exception) {
                $result['errors'][] = $exception::class.': '.$exception->getMessage();
            }

            file_put_contents($file, json_encode($result, JSON_THROW_ON_ERROR));
            exit(0);
        }

        $children[$pid] = $index;
    }

    foreach (array_keys($children) as $pid) {
        pcntl_waitpid($pid, $status);
    }

    $wallSeconds = (hrtime(true) - $startedAt) / 1e9;
    $timings = [];
    $errors = [];

    foreach (array_keys($children) as $index => $pid) {
        $file = $tmpPrefix.'-'.$index.'.json';

        if (! is_file($file)) {
            $errors[] = 'Missing session result '.$index;

            continue;
        }

        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $errors = array_merge($errors, $data['errors'] ?? []);

        foreach ($data['timings'] as $operation => $values) {
            $timings[$operation] = array_merge($timings[$operation] ?? [], $values);
        }

        unlink($file);
    }

    $percentile = function (array $values, float $percentile): float {
        sort($values);
        $index = (int) ceil(($percentile / 100) * count($values)) - 1;

        return $values[max(0, min($index, count($values) - 1))];
    };
    $summary = [];

    foreach ($timings as $operation => $values) {
        $summary[$operation] = [
            'count' => count($values),
            'avg_ms' => round(array_sum($values) / count($values), 3),
            'p50_ms' => round($percentile($values, 50), 3),
            'p95_ms' => round($percentile($values, 95), 3),
            'max_ms' => round(max($values), 3),
        ];
    }

    // SMS worker throughput: process the pending intake intents with a no-op provider.
    $provider = new class implements SmsProvider
    {
        public function send(SmsMessage $message): SmsSendResult
        {
            return SmsSendResult::accepted('bench-'.bin2hex(random_bytes(8)));
        }

        public function lookupStatus(string $providerMessageId): ?SmsStatusResult
        {
            return null;
        }
    };
    $messageIds = app(TenantContext::class)->run(
        $shopId,
        fn (): array => DB::table('sms_outbox')
            ->where('shop_id', $shopId)
            ->where('state', 'pending')
            ->pluck('id')
            ->all(),
    );
    $workerStarted = hrtime(true);

    foreach ($messageIds as $messageId) {
        (new ProcessSmsOutboxMessage($shopId, $messageId))->handle(
            app(SmsDeliveryService::class),
            app(SmsEligibility::class),
            $provider,
            app(SmsTemplates::class),
        );
    }

    $workerSeconds = (hrtime(true) - $workerStarted) / 1e9;

    $explain = [];
    $explainQueries = [
        'bootstrap' => "EXPLAIN (ANALYZE, BUFFERS, FORMAT JSON) select * from repairs where shop_id = '{$shopId}' and branch_id = '{$branchId}' and status_key <> 'collected' order by updated_at desc, id desc limit 100",
        'changes' => "EXPLAIN (ANALYZE, BUFFERS, FORMAT JSON) select * from repair_changes where shop_id = '{$shopId}' and branch_id = '{$branchId}' and seq > 0 order by seq limit 51",
        'lookup' => "EXPLAIN (ANALYZE, BUFFERS, FORMAT JSON) select * from repairs where shop_id = '{$shopId}' and branch_id = '{$branchId}' and display_number = 1",
    ];

    foreach ($explainQueries as $name => $query) {
        $plan = app(TenantContext::class)->run(
            $shopId,
            fn (): array => DB::select($query),
        );
        $explain[$name] = $plan;
    }

    $report = [
        'measured_at' => now()->toIso8601String(),
        'database' => $database,
        'php' => PHP_VERSION,
        'sessions' => $sessions,
        'iterations' => $iterations,
        'repairs' => $repairCount,
        'wall_seconds' => round($wallSeconds, 3),
        'operations' => array_sum(array_map(fn (array $values): int => count($values), $timings)),
        'latency' => $summary,
        'worker' => [
            'messages' => count($messageIds),
            'seconds' => round($workerSeconds, 3),
            'per_second' => $workerSeconds > 0 ? round(count($messageIds) / $workerSeconds, 1) : null,
        ],
        'explain' => $explain,
        'errors' => $errors,
        'server' => [
            'cpu_count' => (int) trim((string) shell_exec('nproc')),
            'memory_total_kb' => (int) (preg_match('/MemTotal:\\s+(\\d+)/', (string) file_get_contents('/proc/meminfo'), $m) ? $m[1] : 0),
        ],
    ];

    file_put_contents(__DIR__.'/../storage/app/benchmark-counter.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";
} finally {
    $cleanup();
}
