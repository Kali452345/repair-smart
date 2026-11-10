<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'shop_id',
    'branch_id',
    'op_id',
    'actor_user_id',
    'command_type',
    'command_digest',
    'repair_id',
    'result',
    'accepted_at',
])]
class CounterOperation extends Model
{
    use HasUuids;

    /**
     * Operation receipts are immutable and map to the technical-design
     * `counter_operations` table.
     */
    protected $table = 'counter_operations';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => 'array',
            'accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Operation receipts are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Operation receipts are immutable.');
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

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }
}
