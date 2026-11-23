<?php

namespace App\Sms;

use App\Finance\QuoteMessages;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\SmsOutboxMessage;
use App\Tenancy\TenantContext;

/**
 * Read-only recheck immediately before provider I/O. A changed consent, shop,
 * branch, recipient, collection setting, or repair status suppresses the send.
 */
final class SmsEligibility
{
    public const SUPPRESS_SHOP_SUSPENDED = 'shop_suspended';

    public const SUPPRESS_BRANCH_INACTIVE = 'branch_inactive';

    public const SUPPRESS_CONSENT_REVOKED = 'consent_revoked';

    public const SUPPRESS_RECIPIENT_MISSING = 'recipient_missing';

    public const SUPPRESS_RECIPIENT_CHANGED = 'recipient_changed';

    public const SUPPRESS_STATUS_CHANGED = 'status_changed';

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function suppressionReason(SmsOutboxMessage $message): ?string
    {
        return $this->tenantContext->run($message->shop_id, function () use ($message): ?string {
            if (! Shop::query()->whereKey($message->shop_id)->where('enabled', true)->exists()) {
                return self::SUPPRESS_SHOP_SUSPENDED;
            }

            $branchActive = Branch::query()
                ->where('shop_id', $message->shop_id)
                ->whereKey($message->branch_id)
                ->where('active', true)
                ->exists();

            if (! $branchActive) {
                return self::SUPPRESS_BRANCH_INACTIVE;
            }

            $repair = Repair::query()
                ->where('shop_id', $message->shop_id)
                ->whereKey($message->repair_id)
                ->first();

            if (! $repair || ! $repair->sms_opt_in) {
                return self::SUPPRESS_CONSENT_REVOKED;
            }

            if (blank($repair->sms_recipient_phone)) {
                return self::SUPPRESS_RECIPIENT_MISSING;
            }

            if ($repair->sms_recipient_phone !== $message->recipient) {
                return self::SUPPRESS_RECIPIENT_CHANGED;
            }

            if ($message->event_type === QuoteMessages::TYPE
                && ! app(QuoteMessages::class)->isCurrent($repair, $message)) {
                return self::SUPPRESS_STATUS_CHANGED;
            }

            if ($message->event_type === SmsIntentRecorder::READY_FOR_COLLECTION) {
                $settings = ShopSettings::query()
                    ->where('shop_id', $message->shop_id)
                    ->first();

                if (! ($settings?->collection_sms_enabled ?? true)) {
                    return SmsIntentRecorder::SUPPRESS_COLLECTION_DISABLED;
                }

                if ($repair->status_key !== 'ready') {
                    return self::SUPPRESS_STATUS_CHANGED;
                }
            }

            return null;
        });
    }
}
