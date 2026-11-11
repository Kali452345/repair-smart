<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A product or board image attached to a catalog entry. The row records the
 * source and license so a takedown/attribution review is possible.
 */
class CatalogImage extends Model
{
    use HasUuids;

    public const KIND_PRODUCT = 'product';

    public const KIND_BOARD = 'board';

    public const KIND_OTHER = 'other';

    protected $table = 'catalog_images';

    protected $fillable = [
        'catalog_entry_id',
        'kind',
        'disk',
        'path',
        'derivatives',
        'mime_type',
        'width',
        'height',
        'bytes',
        'sha256',
        'alt_text',
        'attribution',
        'license',
        'source_url',
        'taken_down_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'derivatives' => 'array',
            'bytes' => 'integer',
            'taken_down_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (CatalogImage $image): void {
            $derivatives = $image->derivatives;

            if (is_array($derivatives)) {
                foreach ($derivatives as $derivative) {
                    if (is_array($derivative)
                        && is_string($derivative['disk'] ?? null)
                        && is_string($derivative['path'] ?? null)) {
                        Storage::disk($derivative['disk'])->delete($derivative['path']);
                    }
                }
            }

            if ($image->disk !== '' && $image->path !== '') {
                Storage::disk($image->disk)->delete($image->path);
            }
        });
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(DeviceCatalogEntry::class, 'catalog_entry_id');
    }

    public function isTakenDown(): bool
    {
        return $this->taken_down_at !== null;
    }
}
