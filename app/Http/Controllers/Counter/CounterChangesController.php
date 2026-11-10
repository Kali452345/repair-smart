<?php

namespace App\Http\Controllers\Counter;

use App\Counter\CounterFeed;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CounterChangesController extends Controller
{
    public function __construct(
        private readonly CounterFeed $feed,
    ) {}

    public function __invoke(Request $request, string $shopSlug, string $branchId): JsonResponse
    {
        $after = $request->query('after', '0');

        if (! is_string($after) || ! preg_match('/^\d{1,19}$/', $after)) {
            throw ValidationException::withMessages([
                'after' => 'The cursor must be a non-negative integer.',
            ]);
        }

        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        return response()->json(
            $this->feed->changes($request->user(), $shop, $branchId, (int) $after),
        );
    }
}
