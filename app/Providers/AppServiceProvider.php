<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Shop;
use App\Policies\BranchPolicy;
use App\Policies\ShopPolicy;
use App\Sms\SmsProvider;
use App\Sms\UnconfiguredSmsProvider;
use App\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn () => new TenantContext);
        $this->app->singleton(SmsProvider::class, UnconfiguredSmsProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Shop::class, ShopPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);

        RateLimiter::for('public-tracking', function (Request $request): Limit {
            return Limit::perMinute(30)->by(
                $request->ip().'|'.$request->route('shopSlug'),
            );
        });

        RateLimiter::for('public-shop', function (Request $request): Limit {
            return Limit::perMinute(60)->by(
                $request->ip().'|'.$request->route('shopSlug'),
            );
        });
    }
}
