<?php

namespace App\Models;

use Database\Factories\ShopFactory;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['slug', 'name', 'enabled'])]
class Shop extends Model implements HasName
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ShopMembership::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(ShopSettings::class);
    }

    public function repairStatuses(): HasMany
    {
        return $this->hasMany(RepairStatus::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(ShopInvitation::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    public function repairStatusEvents(): HasMany
    {
        return $this->hasMany(RepairStatusEvent::class);
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }
}
