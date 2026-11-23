<?php

namespace App\Http\Controllers;

use App\Finance\RepairFinance;
use App\Models\Repair;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicTrackingController extends Controller
{
    public function __invoke(Request $request, string $shopSlug, string $token, RepairFinance $finance): View|RedirectResponse
    {
        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        $hasFinance = $request->routeIs('public.quote', 'public.quote.respond');
        $data = app(TenantContext::class)->run($shop->id, function () use ($request, $shop, $token, $finance, $hasFinance): array {
            $resolve = fn () => $hasFinance ? $finance->resolve($shop, $token) : app(TrackingTokenResolver::class)->resolve($shop, $token);
            $tracking = $resolve();
            abort_unless($tracking, 404);

            $query = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $tracking->branch_id)
                ->whereKey($tracking->repair_id)
                ->with(['device', 'statusEvents' => fn ($events) => $events->orderBy('repair_version')]);
            $repair = ($request->isMethod('POST') ? $query->lockForUpdate() : $query)->firstOrFail();
            abort_if($repair->statusEvents->isEmpty(), 404);

            if ($request->isMethod('POST')) {
                abort_unless($hasFinance && $resolve(), 404);
                $response = $request->validate([
                    'quote_id' => 'required|uuid',
                    'decision' => 'required|in:accepted,declined',
                    'note' => 'nullable|string|max:300',
                ]);
                $finance->decide($repair, $response['quote_id'], $response['decision'], note: $response['note'] ?? null);

                return [];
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
                'device' => trim($repair->device?->make.' '.$repair->device?->model),
                'finance' => $hasFinance ? $finance->snapshot($repair) : null,
                'events' => $events,
                'current' => $events[array_key_last($events)],
            ];
        });

        if ($request->isMethod('POST')) {
            return redirect()->route('public.quote', ['shopSlug' => $shopSlug, 'token' => $token], 303)->with('quote_response', 'Your response was recorded. The repair shop can see it in the counter.');
        }

        return view('public.tracking', [
            'shop' => $shop,
            'brandColor' => $data['brand_color'],
            'logoUrl' => $data['logo_url'],
            'device' => $data['device'],
            'finance' => $data['finance'],
            'events' => $data['events'],
            'current' => $data['current'],
        ]);
    }
}
