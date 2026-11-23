<?php

namespace App\Tracking;

use App\Models\Shop;
use App\Support\ApplicationOrigin;

final class TrackingLinks
{
    /**
     * Build a public tracking URL from the trusted configured origin, never
     * from the request Host header.
     */
    public function url(Shop $shop, string $token): string
    {
        $base = ApplicationOrigin::get();

        return $base.'/s/'.rawurlencode($shop->slug).'/t/'.rawurlencode($token);
    }
}
