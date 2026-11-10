<?php

namespace App\Http\Controllers\Counter;

use App\Counter\CounterFeed;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterTrackingLinkController extends Controller
{
    public function __construct(
        private readonly CounterFeed $feed,
    ) {}

    public function __invoke(Request $request, string $shopSlug, string $branchId, string $repairId): JsonResponse
    {
        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        return response()->json(
            $this->feed->trackingLink($request->user(), $shop, $branchId, $repairId),
        );
    }
}
