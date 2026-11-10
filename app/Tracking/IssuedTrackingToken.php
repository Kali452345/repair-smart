<?php

namespace App\Tracking;

use App\Models\RepairTrackingToken;

final class IssuedTrackingToken
{
    public function __construct(
        public readonly RepairTrackingToken $model,
        public readonly string $token,
    ) {}
}
