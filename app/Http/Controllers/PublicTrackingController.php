<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenResolver;
use Illuminate\Contracts\View\View;

class PublicTrackingController extends Controller
{
    public function __invoke(string $shopSlug, string $token): View
    {
        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        $tracking = app(TrackingTokenResolver::class)->resolve($shop, $token);

        abort_unless($tracking, 404);

        $data = app(TenantContext::class)->run($shop->id, function () use ($shop, $tracking): ?array {
            $repair = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $tracking->branch_id)
                ->whereKey($tracking->repair_id)
                ->with(['statusEvents' => fn ($events) => $events->orderBy('repair_version')])
                ->first();

            if (! $repair || $repair->statusEvents->isEmpty()) {
                return null;
            }

            $settings = ShopSettings::query()
                ->where('shop_id', $shop->id)
                ->first();

            $brandColor = $settings?->brand_color;

            if (! is_string($brandColor) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $brandColor)) {
                $brandColor = '#0F766E';
            }

            $timezone = (string) config('app.shop_timezone', 'Africa/Accra');

            $events = $repair->statusEvents->map(fn ($event): array => [
                'label' => $event->public_label,
                'utc' => $event->created_at->toIso8601String(),
                'local' => $event->created_at->copy()->timezone($timezone)->format('j M Y, H:i'),
            ])->values()->all();

            return [
                'brand_color' => $brandColor,
                'logo_url' => $settings?->logo_digest
                    ? route('public.logo', ['shop' => $shop->slug, 'digest' => $settings->logo_digest])
                    : null,
                'events' => $events,
                'current' => $events[array_key_last($events)],
            ];
        });

        abort_unless($data, 404);

        return view('public.tracking', [
            'shop' => $shop,
            'brandColor' => $data['brand_color'],
            'logoUrl' => $data['logo_url'],
            'events' => $data['events'],
            'current' => $data['current'],
        ]);
    }
}
