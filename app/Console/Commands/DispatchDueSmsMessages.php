<?php

namespace App\Console\Commands;

use App\Sms\SmsSweep;
use Illuminate\Console\Command;

final class DispatchDueSmsMessages extends Command
{
    protected $signature = 'sms:dispatch-due';

    protected $description = 'Dispatch due SMS outbox messages to the queue.';

    public function handle(SmsSweep $sweep): int
    {
        $count = $sweep->dispatchDue();

        $this->info("Dispatched {$count} due SMS message(s).");

        return self::SUCCESS;
    }
}
