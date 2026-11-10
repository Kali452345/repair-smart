<?php

namespace App\Shops;

final class DefaultRepairStatuses
{
    /**
     * Launch statuses and default labels from the technical design. The key and
     * transition graph stay under application control.
     *
     * @var array<int, array{key: string, staff_label: string, public_label: string, sort_order: int}>
     */
    public const STATUSES = [
        ['key' => 'received', 'staff_label' => 'Received', 'public_label' => 'Received', 'sort_order' => 10],
        ['key' => 'diagnosing', 'staff_label' => 'Under Diagnosis', 'public_label' => 'Under Diagnosis', 'sort_order' => 20],
        ['key' => 'awaiting_parts', 'staff_label' => 'Awaiting Parts', 'public_label' => 'Awaiting Parts', 'sort_order' => 30],
        ['key' => 'in_progress', 'staff_label' => 'In Progress', 'public_label' => 'In Progress', 'sort_order' => 40],
        ['key' => 'testing', 'staff_label' => 'Testing', 'public_label' => 'Testing', 'sort_order' => 50],
        ['key' => 'ready', 'staff_label' => 'Ready for Collection', 'public_label' => 'Ready for Collection', 'sort_order' => 60],
        ['key' => 'unrepairable', 'staff_label' => 'Unrepairable', 'public_label' => 'Unrepairable', 'sort_order' => 70],
        ['key' => 'collected', 'staff_label' => 'Collected', 'public_label' => 'Collected', 'sort_order' => 80],
    ];
}
