<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Tenancy\ShopAccessResolver;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureShopPanelAccess
{
    /**
     * Keep the shop panel owner-only on initial and persistent Livewire requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();
        $user = $request->user();

        abort_unless($tenant instanceof Shop && $user, 404);

        $access = app(ShopAccessResolver::class)->forShop($user, $tenant);

        abort_unless($access?->isOwner(), 404);

        return $next($request);
    }
}
