<?php

namespace App\Models;

use App\Enums\SmsDeliveryState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shop_id',
    'branch_id',
    'repair_id',
    'repair_status_event_id',
    'event_key',
    'event_type',
    'state',
    'attempts',
    'next_attempt_at',
    'send_lease_expires_at',
    'send_lease_owner',
    'recipient',
    'payload',
    'provider_message_id',
    'last_error_code',
    'last_error_message',
    'accepted_at',
    'delivered_at',
    'last_status_checked_at',
    'failed_at',
    'suppressed_at',
    'suppression_reason',
])]
#[Hidden(['recipient', 'payload'])]
class SmsOutboxMessage extends Model
{
    use HasUuids;

    protected $table = 'sms_outbox';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => SmsDeliveryState::class,
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'send_lease_expires_at' => 'datetime',
            'recipient' => 'encrypted',
            'payload' => 'encrypted:array',
            'accepted_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_status_checked_at' => 'datetime',
            'failed_at' => 'datetime',
            'suppressed_at' => 'datetime',
        ];
    }

    /**
     * Internal dispatch discovery only. Never expose this query through an
     * unauthenticated or counter-facing route.
     *
     * @param  Builder<SmsOutboxMessage>  $query
     * @return Builder<SmsOutboxMessage>
     */
    public function scopeDueForDispatch(Builder $query): Builder
    {
        return $query
            ->whereIn('state', [SmsDeliveryState::Pending, SmsDeliveryState::RetryWait])
            ->where(function (Builder $due) {
                $due->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', now());
            });
    }

    /**
     * Expired sending leases. The worker must mark these ambiguous, not resend.
     *
     * @param  Builder<SmsOutboxMessage>  $query
     * @return Builder<SmsOutboxMessage>
     */
    public function scopeAbandonedSending(Builder $query): Builder
    {
        return $query
            ->where('state', SmsDeliveryState::Sending)
            ->where(function (Builder $expired) {
                $expired->whereNull('send_lease_expires_at')
                    ->orWhere('send_lease_expires_at', '<=', now());
            });
    }

    /**
     * Accepted rows with a provider ID that are ready for a status poll.
     *
     * @param  Builder<SmsOutboxMessage>  $query
     * @return Builder<SmsOutboxMessage>
     */
    public function scopeDueForStatusPoll(Builder $query): Builder
    {
        return $query
            ->where('state', SmsDeliveryState::Accepted)
            ->whereNotNull('provider_message_id')
            ->where(function (Builder $due) {
                $due->whereNull('last_status_checked_at')
                    ->orWhere('last_status_checked_at', '<=', now()->subMinute());
            });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    public function repairStatusEvent(): BelongsTo
    {
        return $this->belongsTo(RepairStatusEvent::class);
    }
}
