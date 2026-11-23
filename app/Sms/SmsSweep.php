<?php

namespace App\Sms;

use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\Shop;
use App\Models\SmsOutboxMessage;
use App\Tenancy\TenantContext;

/**
 * Internal discovery only. Iterates enabled shops so every due query runs
 * under explicit tenant context with forced RLS.
 */
final class SmsSweep
{
    public const LIMIT_PER_SHOP = 100;

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function dispatchDue(int $limitPerShop = self::LIMIT_PER_SHOP): int
    {
        if (! config('services.sms_delivery_enabled', true)) {
            return 0;
        }

        $dispatched = 0;

        Shop::query()
            ->where('enabled', true)
            ->orderBy('id')
            ->pluck('id')
            ->each(function (string $shopId) use ($limitPerShop, &$dispatched): void {
                $ids = $this->tenantContext->run($shopId, function () use ($limitPerShop): array {
                    $due = SmsOutboxMessage::query()
                        ->dueForDispatch()
                        ->orderBy('next_attempt_at')
                        ->orderBy('id')
                        ->limit($limitPerShop)
                        ->pluck('id')
                        ->all();
                    $abandoned = SmsOutboxMessage::query()
                        ->abandonedSending()
                        ->orderBy('send_lease_expires_at')
                        ->orderBy('id')
                        ->limit($limitPerShop)
                        ->pluck('id')
                        ->all();

                    return array_slice(array_values(array_unique([...$due, ...$abandoned])), 0, $limitPerShop);
                });

                foreach ($ids as $id) {
                    ProcessSmsOutboxMessage::dispatch($shopId, $id);
                    $dispatched++;
                }
            });

        return $dispatched;
    }
}
