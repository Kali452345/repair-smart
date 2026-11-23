<?php

namespace App\Sms;

use App\Enums\SmsDeliveryState;
use App\Models\Shop;
use App\Models\SmsOutboxMessage;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Poll accepted messages with known provider IDs. The provider call runs
 * outside locks; the final update is guarded so duplicate, delayed, or
 * out-of-order statuses cannot regress a delivered/failed row.
 */
final class SmsDeliveryReconciler
{
    public const LIMIT_PER_SHOP = 50;

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SmsProvider $provider,
    ) {}

    public function reconcile(int $limitPerShop = self::LIMIT_PER_SHOP): int
    {
        if (! config('services.sms_delivery_enabled', true)) {
            return 0;
        }

        $checked = 0;

        Shop::query()
            ->where('enabled', true)
            ->orderBy('id')
            ->pluck('id')
            ->each(function (string $shopId) use ($limitPerShop, &$checked): void {
                $ids = $this->tenantContext->run($shopId, fn (): array => SmsOutboxMessage::query()
                    ->dueForStatusPoll()
                    ->orderByRaw('last_status_checked_at asc nulls first')
                    ->orderBy('id')
                    ->limit($limitPerShop)
                    ->pluck('id')
                    ->all());

                foreach ($ids as $id) {
                    $message = $this->tenantContext->run(
                        $shopId,
                        fn (): ?SmsOutboxMessage => SmsOutboxMessage::query()
                            ->where('shop_id', $shopId)
                            ->whereKey($id)
                            ->first(),
                    );

                    if (! $message || ! is_string($message->provider_message_id)) {
                        continue;
                    }

                    $this->markChecked($message);

                    try {
                        $status = $this->provider->lookupStatus($message->provider_message_id);
                    } catch (Throwable) {
                        $status = null;
                    }

                    $this->apply($message, $status);
                    $checked++;
                }
            });

        return $checked;
    }

    public function apply(SmsOutboxMessage $message, ?SmsStatusResult $status): bool
    {
        if ($status === null) {
            return false;
        }

        return DB::transaction(function () use ($message, $status): bool {
            return $this->tenantContext->run($message->shop_id, function () use ($message, $status): bool {
                $locked = SmsOutboxMessage::query()
                    ->where('shop_id', $message->shop_id)
                    ->whereKey($message->id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || $locked->state !== SmsDeliveryState::Accepted) {
                    return false;
                }

                if ($status->status === SmsProviderStatus::Delivered) {
                    $locked->state = SmsDeliveryState::Delivered;
                    $locked->delivered_at = now();
                    $locked->failed_at = null;
                    $locked->next_attempt_at = null;
                    $locked->last_error_code = null;
                    $locked->last_error_message = null;
                    $locked->save();

                    return true;
                }

                if ($status->status === SmsProviderStatus::Failed) {
                    $locked->state = SmsDeliveryState::Failed;
                    $locked->failed_at = now();
                    $locked->next_attempt_at = null;
                    $locked->last_error_code = $status->errorCode ?? 'provider_delivery_failed';
                    $locked->last_error_message = $status->errorMessage ?? 'The provider reports that the message was not delivered.';
                    $locked->save();

                    return true;
                }

                return false;
            });
        });
    }

    private function markChecked(SmsOutboxMessage $message): void
    {
        DB::transaction(function () use ($message): void {
            $this->tenantContext->run($message->shop_id, function () use ($message): void {
                SmsOutboxMessage::query()
                    ->where('shop_id', $message->shop_id)
                    ->whereKey($message->id)
                    ->where('state', SmsDeliveryState::Accepted->value)
                    ->update(['last_status_checked_at' => now()]);
            });
        });
    }
}
