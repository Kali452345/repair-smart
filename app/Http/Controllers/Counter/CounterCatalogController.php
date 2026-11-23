<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Models\DeviceCatalogEntry;
use App\Models\ShopMembership;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterCatalogController extends Controller
{
    public function __construct(
        private readonly ShopAccessResolver $accessResolver,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->authorizeStaffCatalogAccess($user);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'in:phone,tablet,laptop,desktop,other'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'offset' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $query = DeviceCatalogEntry::query()
            ->with(['images' => fn ($images) => $images
                ->where('kind', 'product')
                ->whereNull('taken_down_at')
                ->orderBy('created_at')])
            ->where('status', DeviceCatalogEntry::STATUS_PUBLISHED);

        $term = trim((string) ($validated['q'] ?? ''));

        foreach (preg_split('/\s+/u', $term, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $escaped = addcslashes($word, '\\%_');

            $query->where(function ($entries) use ($escaped): void {
                $entries->where('make', 'ilike', "%{$escaped}%")
                    ->orWhere('model', 'ilike', "%{$escaped}%")
                    ->orWhere('variant', 'ilike', "%{$escaped}%")
                    ->orWhereRaw('aliases::text ILIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('key_specs::text ILIKE ?', ["%{$escaped}%"]);
            });
        }

        if (isset($validated['type'])) {
            $query->where('device_type', $validated['type']);
        }

        $limit = (int) ($validated['limit'] ?? 20);
        $offset = (int) ($validated['offset'] ?? 0);
        $total = $query->count();

        // Distribute the default page across makes; this is not popularity.
        if ($term === '' && ! isset($validated['type'])) {
            $query->orderByRaw('row_number() OVER (PARTITION BY make ORDER BY model, id)');
        }

        $entries = $query
            ->orderBy('make')
            ->orderBy('model')
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $entries->map(function (DeviceCatalogEntry $entry): array {
                $image = $entry->images->first();

                return [
                    'id' => $entry->id,
                    'slug' => $entry->slug,
                    'device_type' => $entry->device_type,
                    'make' => $entry->make,
                    'model' => $entry->model,
                    'variant' => $entry->variant,
                    'aliases' => $entry->aliases ?? [],
                    'key_specs' => $entry->key_specs ?? [],
                    'image' => $image ? [
                        'url' => route('catalog-images.show', $image),
                        'alt_text' => $image->alt_text,
                        'attribution' => $image->attribution,
                        'license' => $image->license,
                    ] : null,
                ];
            })->values()->all(),
            'meta' => [
                'count' => $entries->count(),
                'limit' => $limit,
                'offset' => $offset,
                'total' => $total,
                'has_more' => $offset + $entries->count() < $total,
            ],
        ]);
    }

    private function authorizeStaffCatalogAccess(User $user): void
    {
        if (! $user->enabled) {
            abort(403);
        }

        $memberships = ShopMembership::query()
            ->with('shop')
            ->where('user_id', $user->id)
            ->where('enabled', true)
            ->whereHas('shop', fn ($shops) => $shops->where('enabled', true))
            ->get();

        $hasAccess = $memberships->contains(
            fn (ShopMembership $membership): bool => $membership->shop !== null
                && $this->accessResolver->forShop($user, $membership->shop) !== null,
        );

        abort_unless($hasAccess, 403);
    }
}
