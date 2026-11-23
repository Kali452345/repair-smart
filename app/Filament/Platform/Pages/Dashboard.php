<?php

namespace App\Filament\Platform\Pages;

use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use App\Models\Shop;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected string $view = 'filament.platform.pages.dashboard';

    /**
     * @return array<string, int>
     */
    public function summaryMetrics(): array
    {
        return [
            'enabled_shops' => Shop::query()->where('enabled', true)->count(),
            'total_shops' => Shop::query()->count(),
            'published_catalog' => DeviceCatalogEntry::query()->where('status', DeviceCatalogEntry::STATUS_PUBLISHED)->count(),
            'draft_catalog' => DeviceCatalogEntry::query()->where('status', DeviceCatalogEntry::STATUS_DRAFT)->count(),
            'active_images' => CatalogImage::query()->whereNull('taken_down_at')->count(),
        ];
    }
}
