<?php

namespace App\Tracking;

use App\Models\RepairTrackingToken;
use App\Models\Shop;
use App\Tenancy\TenantContext;

final class TrackingTokenResolver
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function resolve(Shop $shop, string $token): ?RepairTrackingToken
    {
        if (! TrackingTokens::isValidFormat($token)) {
            return null;
        }

        return $this->tenantContext->run($shop->id, fn () => RepairTrackingToken::query()
            ->where('shop_id', $shop->id)
            ->where('token_digest', TrackingTokens::digest($token))
            ->whereNull('rotated_at')
            ->whereNull('revoked_at')
            ->first());
    }
}
