<?php

namespace App\Console\Commands;

trait ReportsOperationsChecks
{
    private function reportChecks(array $checks): int
    {
        $passed = ! in_array(false, array_column($checks, 'passed'), true);
        if ($this->option('json')) {
            $this->line(json_encode([
                'schema_version' => 1,
                'checked_at' => now()->toIso8601String(),
                'automated_checks_passed' => $passed,
                'checks' => $checks,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Check', 'Result', 'Action if failed'], array_map(fn ($check) => [
                $check['name'], $check['passed'] ? 'PASS' : 'FAIL', $check['passed'] ? '—' : $check['action'],
            ], $checks));
            $this->line('Automated evidence only. Live delivery, restore, device and release sign-off remain required.');
        }

        return $passed ? self::SUCCESS : self::FAILURE;
    }
}
