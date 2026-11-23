<?php

namespace App\Operations;

use App\Models\Shop;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Internal CLI only. Counts/timing, never recipients, tokens, payloads or exception text. */
final class OperationalHealth
{
    public function __construct(private readonly Heartbeats $heartbeats, private readonly TenantContext $tenants) {}

    public function checks(): array
    {
        $checks = [Check::result('sms_delivery_enabled', config('services.sms_delivery_enabled', true) === true,
            'SMS is paused for recovery; resume only after reconciliation and worker restart.')];
        try {
            $checks = [...$checks, ...$this->heartbeats->checks()];
        } catch (Throwable) {
            $checks[] = Check::result('heartbeats', false, 'Check the shared cache connection.');
        }
        try {
            if (config('queue.default') !== 'database') {
                $checks[] = Check::result('queue', false, 'Queue monitoring requires the documented database queue.');
            } else {
                $connection = DB::connection(config('queue.connections.database.connection'));
                $due = $connection->table(config('queue.connections.database.table'))
                    ->where('queue', config('queue.connections.database.queue'))
                    ->where('available_at', '<=', now()->timestamp);
                $oldest = (clone $due)->min('available_at');
                $age = $oldest === null ? 0 : max(0, now()->timestamp - (int) $oldest);
                $checks[] = Check::result('queue_lag', $age <= (int) config('operations.queue_max_age'),
                    'Inspect worker supervision and queue backlog; never dump job payloads.',
                    ['due_jobs' => (clone $due)->count(), 'oldest_due_age_seconds' => $age]);
                $failed = DB::connection(config('queue.failed.database'))->table(config('queue.failed.table'))->count();
                $checks[] = Check::result('failed_jobs', $failed === 0, 'Review failed jobs privately and resolve before clearing; do not blindly retry SMS.', ['count' => $failed]);
            }
        } catch (Throwable) {
            $checks[] = Check::result('queue', false, 'Check queue database access privately.');
        }
        try {
            $pending = 0;
            $ambiguous = 0;
            $oldestAge = 0;
            foreach (Shop::query()->orderBy('id')->lazyById(100) as $shop) {
                $metrics = $this->tenants->run($shop->id, function (): array {
                    $due = DB::table('sms_outbox')->whereIn('state', ['pending', 'retry_wait'])
                        ->where(fn ($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()));

                    return [(clone $due)->count(), (clone $due)->min('created_at'),
                        DB::table('sms_outbox')->where('state', 'ambiguous')->count(),
                        DB::table('sms_outbox')->where('state', 'sending')
                            ->where(fn ($query) => $query->whereNull('send_lease_expires_at')->orWhere('send_lease_expires_at', '<=', now()))->count()];
                });
                $pending += $metrics[0];
                $ambiguous += $metrics[2] + $metrics[3];
                $oldestAge = max($oldestAge, $metrics[1] === null ? 0 : max(0, now()->timestamp - CarbonImmutable::parse($metrics[1])->timestamp));
            }
            $checks[] = Check::result('sms_backlog', $oldestAge <= (int) config('operations.sms_max_age'),
                'Inspect provider availability and due SMS; keep ambiguous sends out of automatic retries.', ['due_count' => $pending, 'oldest_age_seconds' => $oldestAge]);
            $checks[] = Check::result('sms_ambiguous', $ambiguous === 0, 'Reconcile uncertain or expired sends with the provider before owner-directed retry.', ['count' => $ambiguous]);
        } catch (Throwable) {
            $checks[] = Check::result('sms_backlog', false, 'Check tenant-scoped SMS discovery privately.');
        }

        $free = @disk_free_space(storage_path());
        $checks[] = Check::result('storage', $free !== false && $free >= (int) config('operations.minimum_free_bytes')
            && is_writable(storage_path('app/private')) && is_writable(storage_path('framework')),
            'Restore storage permissions or free disk space on the application volume.', ['free_bytes' => $free === false ? null : (int) $free]);

        try {
            $receipt = json_decode((string) @file_get_contents((string) config('operations.backup_receipt')), true, flags: JSON_THROW_ON_ERROR);
            $time = $receipt['completed_at'] ?? null;
            $age = is_string($time) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|\+00:00)$/D', $time)
                ? now()->timestamp - CarbonImmutable::parse($time)->timestamp : null;
        } catch (Throwable) {
            $age = null;
        }
        $checks[] = Check::result('backup_age', $age !== null && $age >= 0 && $age <= (int) config('operations.backup_max_age'),
            'Verify a fresh off-host backup, then atomically publish its UTC completion receipt; a receipt is not restore proof.', ['age_seconds' => $age]);

        return $checks;
    }
}
