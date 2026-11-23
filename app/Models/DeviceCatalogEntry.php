<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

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

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            if (! $entry->isPublished()) {
                return;
            }

            $errors = [];

            if (blank($entry->source)) {
                $errors['source'] = 'Record the source of the facts before publishing.';
            }

            if ($entry->verified_at === null) {
                $errors['verified_at'] = 'Record when the facts were verified before publishing.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        });
    }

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
