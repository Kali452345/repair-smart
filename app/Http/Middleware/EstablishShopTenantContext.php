<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Tenancy\TenantContext;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EstablishShopTenantContext
{
    /**
     * Run owner-panel requests with the transaction-local shop setting so
     * branch, settings, and status queries pass forced RLS.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        abort_unless($tenant instanceof Shop, 404);

        return app(TenantContext::class)->run($tenant->id, fn () => $next($request));
    }
}
