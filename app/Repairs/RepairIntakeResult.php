<?php

namespace App\Repairs;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatusEvent;

final class RepairIntakeResult
{
    public function __construct(
        public readonly Repair $repair,
        public readonly RepairStatusEvent $event,
        public readonly Customer $customer,
        public readonly Device $device,
        public readonly Branch $branch,
    ) {}
}
