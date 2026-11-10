<?php

namespace App\Shops;

use App\Audit\AuditLogger;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ShopLifecycle
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function suspend(Shop $shop, ?User $actor = null): Shop
    {
        return $this->setEnabled($shop, false, 'shop.suspended', 'Suspended the shop.', $actor);
    }

    public function reactivate(Shop $shop, ?User $actor = null): Shop
    {
        return $this->setEnabled($shop, true, 'shop.reactivated', 'Reactivated the shop.', $actor);
    }

    private function setEnabled(
        Shop $shop,
        bool $enabled,
        string $action,
        string $summary,
        ?User $actor,
    ): Shop {
        if ($shop->enabled === $enabled) {
            return $shop;
        }

        return DB::transaction(function () use ($shop, $enabled, $action, $summary, $actor): Shop {
            $shop->enabled = $enabled;
            $shop->save();

            $this->auditLogger->record(
                action: $action,
                shop: $shop,
                actor: $actor,
                targetType: 'shop',
                targetId: $shop->id,
                changedFields: ['enabled'],
                summary: $summary,
            );

            return $shop;
        });
    }
}
