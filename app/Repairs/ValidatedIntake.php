<?php

namespace App\Repairs;

use App\Enums\DeviceLockState;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Shop;

final class ValidatedIntake
{
    public function __construct(
        public readonly Shop $shop,
        public readonly Branch $branch,
        public readonly ?Customer $customer,
        public readonly ?string $customerName,
        public readonly ?string $customerPhone,
        public readonly ?Device $device,
        public readonly ?string $deviceType,
        public readonly ?string $deviceMake,
        public readonly ?string $deviceModel,
        public readonly ?string $deviceCatalogId,
        public readonly ?DeviceLockState $lockState,
        public readonly string $complaint,
        public readonly ?string $conditionNote,
        public readonly bool $smsOptIn,
        public readonly ?string $recipientPhone,
        public readonly ?string $deviceModelCode = null,
    ) {}

    public function usesExistingCustomer(): bool
    {
        return $this->customer !== null;
    }

    public function usesExistingDevice(): bool
    {
        return $this->device !== null;
    }
}
