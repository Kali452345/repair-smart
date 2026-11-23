<?php

namespace App\Filament\Shop\Pages;

use App\Enums\SmsDeliveryState;
use App\Models\Branch;
use App\Models\RepairTrackingToken;
use App\Models\Shop;
use App\Models\ShopInvitation;
use App\Models\ShopMembership;
use App\Models\SmsOutboxMessage;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected string $view = 'filament.shop.pages.dashboard';

    /**
     * @return array<string, int>
     */
    public function summaryMetrics(): array
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        return app(TenantContext::class)->run($tenant->id, fn (): array => [
            'active_branches' => Branch::query()
                ->where('shop_id', $tenant->id)
                ->where('active', true)
                ->count(),
            'enabled_staff' => ShopMembership::query()
                ->where('shop_id', $tenant->id)
                ->where('enabled', true)
                ->count(),
            'pending_invitations' => ShopInvitation::query()
                ->where('shop_id', $tenant->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->count(),
            'active_links' => RepairTrackingToken::query()
                ->where('shop_id', $tenant->id)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->count(),
            'ambiguous_sms' => SmsOutboxMessage::query()
                ->where('shop_id', $tenant->id)
                ->where('state', SmsDeliveryState::Ambiguous->value)
                ->count(),
        ]);
    }
}
