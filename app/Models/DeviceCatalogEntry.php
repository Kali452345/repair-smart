<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Global, curated device reference data. It is optional reference material;
 * each device row keeps its own copied type/make/model snapshot.
 */
class DeviceCatalogEntry extends Model
{
    use HasUuids;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_RETIRED = 'retired';

    protected $table = 'device_catalog_entries';

    protected $fillable = [
        'slug',
        'device_type',
        'make',
        'model',
        'variant',
        'aliases',
        'key_specs',
        'status',
        'source',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'key_specs' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(CatalogImage::class, 'catalog_entry_id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
