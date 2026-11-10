<?php

namespace App\Tracking;

use App\Models\Shop;
use LogicException;

final class TrackingLinks
{
    /**
     * Build a public tracking URL from the trusted configured origin, never
     * from the request Host header.
     */
    public function url(Shop $shop, string $token): string
    {
        $base = rtrim((string) config('app.url'), '/');

        if (! preg_match('~^https?://[^/]+$~', $base)) {
            throw new LogicException('APP_URL must be an absolute HTTP(S) origin.');
        }

        return $base.'/s/'.rawurlencode($shop->slug).'/t/'.rawurlencode($token);
    }
}
