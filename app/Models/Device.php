<?php

namespace App\Models;

use App\Enums\DeviceLockState;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'shop_id',
    'customer_id',
    'catalog_device_id',
    'device_type',
    'make',
    'model',
    'model_code',
    'lock_state',
])]
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lock_state' => DeviceLockState::class,
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function catalogDevice(): BelongsTo
    {
        return $this->belongsTo(DeviceCatalogEntry::class, 'catalog_device_id');
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }
}
