<?php

namespace App\Console\Commands;

use App\Jobs\RecordOperationsHeartbeat;
use App\Operations\Heartbeats;
use Illuminate\Console\Command;

final class OperationsHeartbeat extends Command
{
    protected $signature = 'ops:heartbeat';

    protected $description = 'Record scheduler progress and enqueue a bounded worker probe (no SMS).';

    public function handle(Heartbeats $heartbeats): int
    {
        $heartbeats->scheduler();
        RecordOperationsHeartbeat::dispatch(now()->timestamp);
        $this->info('Scheduler heartbeat recorded; worker probe dispatched if not already queued.');

        return self::SUCCESS;
    }
}
