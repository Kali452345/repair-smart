<?php

namespace App\Filament\Platform\Pages;

use Filament\Pages\Page;

class PlatformSettings extends Page
{
    protected static ?string $navigationLabel = 'Platform settings';

    protected static ?string $title = 'Platform settings';

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.platform.pages.platform-settings';
}
