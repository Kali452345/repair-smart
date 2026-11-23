<?php

namespace App\Console\Commands;

use App\Operations\ProductionPreflight as Preflight;
use Illuminate\Console\Command;

final class ProductionPreflight extends Command
{
    use ReportsOperationsChecks;

    protected $signature = 'ops:preflight {--json : Emit bounded machine-readable checks without secrets}';

    protected $description = 'Read-only production configuration, migration and runtime-role checks (not launch approval).';

    public function handle(Preflight $preflight): int
    {
        return $this->reportChecks($preflight->checks());
    }
}
