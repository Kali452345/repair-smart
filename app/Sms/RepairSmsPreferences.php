<?php

namespace App\Sms;

use App\Audit\AuditLogger;
use App\Enums\SmsDeliveryState;
use App\Models\Repair;
use App\Models\SmsOutboxMessage;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Owner-only repair SMS preference changes. The opt-out clears consent and
 * suppresses unsent delivery rows; accepted/sending rows are left to the
 * worker's claim-time recheck because they may already be in flight.
 */
final class RepairSmsPreferences
{
    public const SUPPRESS_OWNER_OPT_OUT = 'owner_opt_out';

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function optOut(Repair $repair, User $actor): int
    {
        return DB::transaction(function () use ($repair, $actor): int {
            return $this->tenantContext->run($repair->shop_id, function () use ($repair, $actor): int {
                $locked = Repair::query()
                    ->where('shop_id', $repair->shop_id)
                    ->whereKey($repair->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $access = $this->accessResolver->forShop($actor, $locked->shop);

                if (! $access?->isOwner()) {
                    throw new AuthorizationException('Only an owner can change repair SMS preferences.');
                }

                $wasOptedIn = (bool) $locked->sms_opt_in;
                $locked->sms_opt_in = false;
                $locked->save();

                $suppressed = $this->suppressUnsent($locked);

                if ($wasOptedIn || $suppressed > 0) {
                    $this->auditLogger->record(
                        action: 'repair.sms_opted_out',
                        shop: $locked->shop,
                        branch: $locked->branch,
                        actor: $actor,
                        targetType: 'repair',
                        targetId: $locked->id,
                        changedFields: $suppressed > 0
                            ? ['sms_opt_in', 'sms_outbox']
                            : ['sms_opt_in'],
                        summary: 'Turned off future SMS for a repair.',
                    );
                }

                return $suppressed;
            });
        });
    }

    private function suppressUnsent(Repair $repair): int
    {
        $messages = SmsOutboxMessage::query()
            ->where('shop_id', $repair->shop_id)
            ->where('repair_id', $repair->id)
            ->whereIn('state', [
                SmsDeliveryState::Pending->value,
                SmsDeliveryState::RetryWait->value,
            ])
            ->lockForUpdate()
            ->get();

        foreach ($messages as $message) {
            $message->state = SmsDeliveryState::Suppressed;
            $message->next_attempt_at = null;
            $message->send_lease_expires_at = null;
            $message->send_lease_owner = null;
            $message->suppressed_at = now();
            $message->suppression_reason = self::SUPPRESS_OWNER_OPT_OUT;
            $message->save();
        }

        return $messages->count();
    }
}
