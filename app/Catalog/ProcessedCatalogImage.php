<?php

namespace App\Catalog;

/**
 * The stored locations and dimensions produced by the catalog image pipeline.
 */
final class ProcessedCatalogImage
{
    /**
     * @param  array<string, array<string, mixed>>  $derivatives
     */
    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly array $derivatives,
        public readonly string $mimeType,
        public readonly int $width,
        public readonly int $height,
        public readonly int $bytes,
        public readonly string $sha256,
    ) {}
}
