<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\ShopSettings;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicLogoController extends Controller
{
    public function __invoke(Shop $shop, string $digest): StreamedResponse
    {
        abort_unless($shop->enabled, 404);

        $settings = app(TenantContext::class)->run(
            $shop->id,
            fn () => ShopSettings::query()->where('shop_id', $shop->id)->first(),
        );

        abort_unless(
            $settings
                && $settings->logo_digest === $digest
                && $settings->logo_path
                && Storage::disk('public')->exists($settings->logo_path),
            404,
        );

        return Storage::disk('public')->response($settings->logo_path, null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => '"'.$settings->logo_digest.'"',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
