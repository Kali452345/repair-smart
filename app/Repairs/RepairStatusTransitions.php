<?php

namespace App\Repairs;

final class RepairStatusTransitions
{
    /**
     * @var array<string, array<int, string>>
     */
    public const ALLOWED = [
        'received' => ['diagnosing', 'in_progress', 'unrepairable'],
        'diagnosing' => ['awaiting_parts', 'in_progress', 'unrepairable'],
        'awaiting_parts' => ['in_progress', 'unrepairable'],
        'in_progress' => ['awaiting_parts', 'testing', 'unrepairable'],
        'testing' => ['in_progress', 'ready', 'unrepairable'],
        'ready' => ['collected', 'in_progress'],
        'unrepairable' => ['collected', 'diagnosing'],
        'collected' => [],
    ];

    /**
     * @return array<int, string>
     */
    public static function allowed(string $from): array
    {
        return self::ALLOWED[$from] ?? [];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::allowed($from), true);
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::ALLOWED);
    }
}
