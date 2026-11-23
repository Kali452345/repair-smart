<?php

namespace App\Operations;

final class Check
{
    /** @return array{name: string, passed: bool, action: string, metrics: array} */
    public static function result(string $name, bool $passed, string $action, array $metrics = []): array
    {
        return compact('name', 'passed', 'action', 'metrics');
    }
}
