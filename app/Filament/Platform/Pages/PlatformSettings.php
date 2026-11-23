<?php

namespace App\Filament\Platform\Pages;

use App\Enums\MembershipRole;
use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use App\Models\Shop;
use App\Models\ShopInvitation;
use Filament\Pages\Page;

class PlatformSettings extends Page
{
    protected static ?string $navigationLabel = 'Platform settings';

    protected static ?string $title = 'Platform settings';

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.platform.pages.platform-settings';

    /**
     * @return array<string, mixed>
     */
    public function operationalSnapshot(): array
    {
        return [
            'app_url' => (string) config('app.url'),
            'shop_timezone' => (string) config('app.shop_timezone', 'Africa/Accra'),
            'sms_driver' => (string) config('sms.driver', config('services.sms.driver', 'log')),
            'enabled_shops' => Shop::query()->where('enabled', true)->count(),
            'suspended_shops' => Shop::query()->where('enabled', false)->count(),
            'pending_owner_invites' => ShopInvitation::query()
                ->where('role', MembershipRole::Owner->value)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->count(),
            'published_catalog' => DeviceCatalogEntry::query()->where('status', DeviceCatalogEntry::STATUS_PUBLISHED)->count(),
            'draft_catalog' => DeviceCatalogEntry::query()->where('status', DeviceCatalogEntry::STATUS_DRAFT)->count(),
            'active_images' => CatalogImage::query()->whereNull('taken_down_at')->count(),
            'taken_down_images' => CatalogImage::query()->whereNotNull('taken_down_at')->count(),
        ];
    }
}
