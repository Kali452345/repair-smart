<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Shop;
use App\Policies\BranchPolicy;
use App\Policies\ShopPolicy;
use App\Sms\HubtelSmsProvider;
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
        $this->app->singleton(SmsProvider::class, function ($app): SmsProvider {
            $config = (array) $app['config']->get('services.hubtel.sms', []);

            if (filled($config['client_id'] ?? null)
                && filled($config['client_secret'] ?? null)
                && filled($config['sender_id'] ?? null)) {
                return $app->make(HubtelSmsProvider::class);
            }

            return new UnconfiguredSmsProvider;
        });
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

        foreach ([
            'session' => 60,
            'bootstrap' => 120,
            'changes' => 120,
            'repair' => 120,
            'tracking-link' => 60,
            'lookup' => 60,
            'config' => 120,
            'catalog' => 120,
            'commands' => 120,
        ] as $name => $default) {
            RateLimiter::for('counter-'.$name, function (Request $request) use ($name, $default): Limit {
                return Limit::perMinute(
                    (int) config('counter.rate_limits.'.$name, $default),
                )->by('counter-'.$name.'|'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
            });
        }
    }
}
