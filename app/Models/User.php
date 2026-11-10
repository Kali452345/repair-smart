<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\MembershipRole;
use App\Tenancy\ShopAccessResolver;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_platform_admin' => 'boolean',
            'enabled' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function shopMemberships(): HasMany
    {
        return $this->hasMany(ShopMembership::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->enabled) {
            return false;
        }

        return match ($panel->getId()) {
            'platform' => $this->is_platform_admin,
            'shop' => $this->getTenants($panel)->isNotEmpty(),
            default => false,
        };
    }

    public function getTenants(Panel $panel): Collection
    {
        if ($panel->getId() !== 'shop' || ! $this->enabled) {
            return collect();
        }

        return Shop::query()
            ->where('enabled', true)
            ->whereHas('memberships', function (Builder $query): void {
                $query->where('user_id', $this->id)
                    ->where('enabled', true)
                    ->where('role', MembershipRole::Owner->value);
            })
            ->orderBy('name')
            ->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        if (! $tenant instanceof Shop || ! $this->enabled || ! $tenant->enabled) {
            return false;
        }

        return app(ShopAccessResolver::class)->forShop($this, $tenant)?->isOwner() ?? false;
    }
}
