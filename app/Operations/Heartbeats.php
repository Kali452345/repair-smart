<?php

namespace App\Operations;

use Illuminate\Support\Facades\Cache;

final class Heartbeats
{
    public const SCHEDULER = 'operations:scheduler:v1';

    public const WORKER = 'operations:worker:v1';

    public function scheduler(): void
    {
        Cache::put(self::SCHEDULER, now()->timestamp, now()->addDay());
    }

    public function worker(int $dispatchedAt): void
    {
        Cache::put(self::WORKER, ['dispatched_at' => $dispatchedAt, 'completed_at' => now()->timestamp], now()->addDay());
    }

    public function checks(): array
    {
        $scheduler = Cache::get(self::SCHEDULER);
        $worker = Cache::get(self::WORKER);
        $limit = max(60, (int) config('operations.heartbeat_max_age'));
        $age = fn ($time) => is_int($time) ? now()->timestamp - $time : null;
        $schedulerAge = $age($scheduler);
        $dispatchedAge = $age(is_array($worker) ? ($worker['dispatched_at'] ?? null) : null);
        $completedAge = $age(is_array($worker) ? ($worker['completed_at'] ?? null) : null);

        return [
            Check::result('scheduler_heartbeat', $schedulerAge !== null && $schedulerAge >= 0 && $schedulerAge <= $limit,
                'Check the one-minute scheduler and its logs.', ['age_seconds' => $schedulerAge]),
            Check::result('worker_heartbeat', $dispatchedAge !== null && $completedAge !== null
                && $completedAge >= 0 && $dispatchedAge >= $completedAge && $dispatchedAge <= $limit,
                'Check the supervised worker and default queue; an old queued probe cannot prove current health.',
                ['dispatch_age_seconds' => $dispatchedAge, 'completion_age_seconds' => $completedAge]),
        ];
    }
}
