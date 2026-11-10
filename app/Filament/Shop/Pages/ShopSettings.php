<?php

namespace App\Filament\Shop\Pages;

use Filament\Pages\Page;

class ShopSettings extends Page
{
    protected static ?string $navigationLabel = 'Shop settings';

    protected static ?string $title = 'Shop settings';

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.shop.pages.shop-settings';
}
