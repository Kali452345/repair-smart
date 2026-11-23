<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Repair-scoped credentials. Never serialize or include in offline projections. */
class RepairUnlock extends Model
{
    protected $primaryKey = 'repair_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['unlock_value'];

    protected function casts(): array
    {
        return ['unlock_value' => 'encrypted', 'expires_at' => 'datetime'];
    }
}
