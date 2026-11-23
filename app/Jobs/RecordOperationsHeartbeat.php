<?php

namespace App\Jobs;

use App\Operations\Heartbeats;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/** No personal data. Expiring uniqueness bounds probes during a worker outage. */
final class RecordOperationsHeartbeat implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 10;

    public int $uniqueFor = 300;

    public function __construct(public readonly int $dispatchedAt) {}

    public function handle(Heartbeats $heartbeats): void
    {
        $heartbeats->worker($this->dispatchedAt);
    }
}
