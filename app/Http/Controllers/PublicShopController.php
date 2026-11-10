<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\ShopSettings;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;

class PublicShopController extends Controller
{
    public function __invoke(string $shopSlug): View
    {
        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        $settings = app(TenantContext::class)->run(
            $shop->id,
            fn () => ShopSettings::query()->where('shop_id', $shop->id)->first(),
        );

        $brandColor = $settings?->brand_color;

        if (! is_string($brandColor) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $brandColor)) {
            $brandColor = '#0F766E';
        }

        return view('public.shop', [
            'shop' => $shop,
            'brandColor' => $brandColor,
            'logoUrl' => $settings?->logo_digest
                ? route('public.logo', ['shop' => $shop->slug, 'digest' => $settings->logo_digest])
                : null,
        ]);
    }
}
