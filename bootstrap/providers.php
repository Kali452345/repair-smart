<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\PlatformPanelProvider;
use App\Providers\Filament\ShopPanelProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    PlatformPanelProvider::class,
    ShopPanelProvider::class,
    FortifyServiceProvider::class,
];
