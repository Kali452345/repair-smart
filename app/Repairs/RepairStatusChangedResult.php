<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\RepairStatusEvent;

final class RepairStatusChangedResult
{
    public function __construct(
        public readonly Repair $repair,
        public readonly RepairStatusEvent $event,
    ) {}
}
