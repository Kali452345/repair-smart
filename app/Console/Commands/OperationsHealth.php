<?php

namespace App\Console\Commands;

use App\Operations\Check;
use App\Operations\OperationalHealth;
use Illuminate\Console\Command;

final class OperationsHealth extends Command
{
    use ReportsOperationsChecks;

    protected $signature = 'ops:health {--json : Emit only counts/timing and safe actions} {--test-alert : Force a failure to test the external alert route}';

    protected $description = 'Check scheduler, worker, queue, SMS, storage and backup health through private CLI.';

    public function handle(OperationalHealth $health): int
    {
        $checks = $health->checks();
        if ($this->option('test-alert')) {
            $checks[] = Check::result('operator_test_alert', false, 'Verify the external monitor reaches the approved incident owner, then remove --test-alert.');
        }

        return $this->reportChecks($checks);
    }
}
