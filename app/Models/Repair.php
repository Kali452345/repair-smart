<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'shop_id',
    'branch_id',
    'customer_id',
    'device_id',
    'display_number',
    'status_key',
    'version',
    'complaint',
    'condition_note',
    'sms_opt_in',
    'sms_recipient_phone',
])]
class Repair extends Model
{
    use HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_number' => 'integer',
            'version' => 'integer',
            'sms_opt_in' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(RepairStatus::class, 'status_key', 'key')
            ->where('repair_statuses.shop_id', $this->shop_id);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(RepairStatusEvent::class);
    }

    public function getReferenceAttribute(): string
    {
        return 'RS-'.str_pad((string) $this->display_number, 6, '0', STR_PAD_LEFT);
    }
}
