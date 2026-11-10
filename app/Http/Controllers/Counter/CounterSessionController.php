<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ShopMembership;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CounterSessionController extends Controller
{
    public function __construct(
        private readonly ShopAccessResolver $accessResolver,
    ) {}

    /**
     * Return the private counter session identity and authorized scope.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'is_platform_admin' => $user->is_platform_admin,
            ],
            'csrf_token' => csrf_token(),
            'shops' => $this->authorizedShops($user),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function authorizedShops(User $user): array
    {
        if (! $user->enabled) {
            return [];
        }

        $memberships = ShopMembership::query()
            ->with('shop')
            ->where('user_id', $user->id)
            ->where('enabled', true)
            ->whereHas('shop', fn ($shops) => $shops->where('enabled', true))
            ->get()
            ->filter(fn (ShopMembership $membership): bool => $membership->shop !== null)
            ->sortBy(fn (ShopMembership $membership): string => $membership->shop->name."\0".$membership->shop->id)
            ->values();

        return $memberships
            ->map(function (ShopMembership $membership) use ($user): ?array {
                $access = $this->accessResolver->forShop($user, $membership->shop);

                if (! $access) {
                    return null;
                }

                return [
                    'id' => $access->shop->id,
                    'slug' => $access->shop->slug,
                    'name' => $access->shop->name,
                    'role' => $access->role()->value,
                    'branches' => $this->branches($access->branches),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Branch>  $branches
     * @return array<int, array{id: string, name: string}>
     */
    private function branches(Collection $branches): array
    {
        return $branches
            ->sortBy(fn ($branch): string => $branch->name."\0".$branch->id)
            ->map(fn ($branch): array => [
                'id' => $branch->id,
                'name' => $branch->name,
            ])
            ->values()
            ->all();
    }
}
