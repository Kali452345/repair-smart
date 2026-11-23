<?php

namespace App\Providers\Filament;

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureShopPanelAccess;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Http\Middleware\EstablishShopTenantContext;
use App\Models\Shop;
use App\Support\LocalAvatarProvider;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class ShopPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('shop')
            ->path('shop')
            ->brandName('Repair Smart Shop')
            ->brandLogo(fn () => view('filament.brand'))
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->font('Inter', provider: LocalFontProvider::class)
            ->darkMode(false)
            ->viteTheme('resources/css/filament/workspace.css')
            ->colors([
                'primary' => '#216345',
            ])
            ->tenant(Shop::class, slugAttribute: 'slug')
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn () => view('filament.topbar-context'),
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn () => view('filament.mobile-context-bar'),
            )
            ->navigationItems([
                NavigationItem::make('Repair counter')
                    ->url('/counter')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->group('Workspace')
                    ->sort(90),
                NavigationItem::make('Your account')
                    ->url('/account')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->group('Workspace')
                    ->sort(91),
            ])
            ->discoverResources(in: app_path('Filament/Shop/Resources'), for: 'App\Filament\Shop\Resources')
            ->discoverPages(in: app_path('Filament/Shop/Pages'), for: 'App\Filament\Shop\Pages')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                AssignRequestId::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                EnsureUserIsEnabled::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ], isPersistent: true)
            ->tenantMiddleware([
                EnsureShopPanelAccess::class,
                EstablishShopTenantContext::class,
            ], isPersistent: true);
    }
}
