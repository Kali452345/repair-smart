<?php

namespace App\Sms;

use App\Audit\AuditLogger;
use App\Enums\SmsDeliveryState;
use App\Jobs\ProcessSmsOutboxMessage;
use App\Models\SmsOutboxMessage;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Owner-only decisions for ambiguous deliveries. Retrying is explicit and
 * resets the four-attempt cycle; closing records a sanitized operator outcome.
 */
final class SmsReconciliation
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function retry(SmsOutboxMessage $message, User $actor): bool
    {
        return DB::transaction(function () use ($message, $actor): bool {
            return $this->tenantContext->run($message->shop_id, function () use ($message, $actor): bool {
                $locked = $this->lockForOwner($message, $actor);

                if ($locked->state !== SmsDeliveryState::Ambiguous) {
                    return false;
                }

                $locked->state = SmsDeliveryState::Pending;
                $locked->attempts = 0;
                $locked->next_attempt_at = now();
                $locked->send_lease_owner = null;
                $locked->send_lease_expires_at = null;
                $locked->provider_message_id = null;
                $locked->accepted_at = null;
                $locked->delivered_at = null;
                $locked->failed_at = null;
                $locked->last_error_code = null;
                $locked->last_error_message = null;
                $locked->save();

                $this->auditLogger->record(
                    action: 'sms.delivery.retry_approved',
                    shop: $locked->shop,
                    branch: $locked->branch,
                    actor: $actor,
                    targetType: 'sms_outbox',
                    targetId: $locked->id,
                    changedFields: ['state', 'attempts', 'next_attempt_at'],
                    summary: 'Approved a retry for an ambiguous SMS.',
                );

                ProcessSmsOutboxMessage::dispatch($locked->shop_id, $locked->id)->afterCommit();

                return true;
            });
        });
    }

    public function markFailed(SmsOutboxMessage $message, User $actor): bool
    {
        return DB::transaction(function () use ($message, $actor): bool {
            return $this->tenantContext->run($message->shop_id, function () use ($message, $actor): bool {
                $locked = $this->lockForOwner($message, $actor);

                if ($locked->state !== SmsDeliveryState::Ambiguous) {
                    return false;
                }

                $locked->state = SmsDeliveryState::Failed;
                $locked->failed_at = now();
                $locked->next_attempt_at = null;
                $locked->send_lease_owner = null;
                $locked->send_lease_expires_at = null;
                $locked->last_error_code = 'operator_closed';
                $locked->last_error_message = 'Closed after operator review.';
                $locked->save();

                $this->auditLogger->record(
                    action: 'sms.delivery.failed_confirmed',
                    shop: $locked->shop,
                    branch: $locked->branch,
                    actor: $actor,
                    targetType: 'sms_outbox',
                    targetId: $locked->id,
                    changedFields: ['state', 'failed_at'],
                    summary: 'Closed an ambiguous SMS after operator review.',
                );

                return true;
            });
        });
    }

    private function lockForOwner(SmsOutboxMessage $message, User $actor): SmsOutboxMessage
    {
        $locked = SmsOutboxMessage::query()
            ->where('shop_id', $message->shop_id)
            ->whereKey($message->id)
            ->lockForUpdate()
            ->firstOrFail();

        $access = $this->accessResolver->forShop($actor, $locked->shop);

        if (! $access?->isOwner()) {
            throw new AuthorizationException('Only an owner can reconcile SMS delivery.');
        }

        return $locked;
    }
}
