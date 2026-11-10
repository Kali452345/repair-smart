<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Shop;
use App\Repairs\RepairLookup;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CounterLookupController extends Controller
{
    public function __construct(
        private readonly RepairLookup $lookup,
        private readonly TenantContext $tenantContext,
    ) {}

    public function __invoke(Request $request, string $shopSlug, string $branchId): JsonResponse
    {
        $mode = $request->query('mode');
        $term = $request->query('q');

        if (! in_array($mode, ['customer', 'repair'], true)) {
            throw ValidationException::withMessages([
                'mode' => 'Choose customer or repair lookup.',
            ]);
        }

        if (! is_string($term)) {
            throw ValidationException::withMessages([
                'q' => 'Enter between 2 and 100 characters.',
            ]);
        }

        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        $branch = $this->tenantContext->run($shop->id, fn () => Branch::query()
            ->where('shop_id', $shop->id)
            ->whereKey($branchId)
            ->where('active', true)
            ->first());

        abort_unless($branch, 404);

        $results = $mode === 'customer'
            ? $this->lookup->customers($request->user(), $shop, $branch, $term)
            : $this->lookup->repairs($request->user(), $shop, $branch, $term);

        return response()->json([
            'mode' => $mode,
            'results' => $results,
        ]);
    }
}
