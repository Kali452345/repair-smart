<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Repairs\RepairUnlocks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterUnlockController extends Controller
{
    public function __invoke(Request $request, string $shopSlug, string $branchId, string $repairId, RepairUnlocks $unlocks): JsonResponse
    {
        $shop = Shop::where('slug', $shopSlug)->where('enabled', true)->firstOrFail();
        $operation = match ($request->method()) {
            'PUT' => 'save', 'DELETE' => 'clear', default => 'reveal'
        };
        $data = $operation === 'save' ? $request->validate([
            'kind' => ['required', 'in:pin,pattern,password'],
            'unlock_value' => ['required', 'string', 'max:128'],
            'customer_agreed' => ['required', 'accepted'],
        ]) : [];

        return response()->json($unlocks->handle($request->user(), $shop, $branchId, $repairId, $operation, $data));
    }
}
