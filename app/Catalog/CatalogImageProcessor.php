<?php

namespace App\Catalog;

use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Validate, sanitize, and store catalog images. Product images are public;
 * board photos remain on the private local disk. Originals are always private.
 */
final class CatalogImageProcessor
{
    private const MAX_SOURCE_BYTES = 5 * 1024 * 1024;

    private const MAX_SOURCE_DIMENSION = 3000;

    private const MAX_640_BYTES = 180 * 1024;

    private const MAX_128_BYTES = 30 * 1024;

    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function store(
        UploadedFile $file,
        DeviceCatalogEntry $entry,
        string $kind,
        string $altText,
        ?string $attribution,
        string $license,
        ?string $sourceUrl,
    ): CatalogImage {
        $kind = in_array($kind, [CatalogImage::KIND_PRODUCT, CatalogImage::KIND_BOARD, CatalogImage::KIND_OTHER], true)
            ? $kind
            : CatalogImage::KIND_PRODUCT;

        $altText = trim($altText);
        $attribution = $attribution !== null ? trim($attribution) : null;
        $license = trim($license);
        $sourceUrl = $sourceUrl !== null ? trim($sourceUrl) : null;

        $this->validateMetadata($altText, $attribution, $license, $sourceUrl);

        $processed = $this->process($file, $entry, $kind);

        try {
            return CatalogImage::create([
                'catalog_entry_id' => $entry->id,
                'kind' => $kind,
                'disk' => $processed->disk,
                'path' => $processed->path,
                'derivatives' => $processed->derivatives,
                'mime_type' => $processed->mimeType,
                'width' => $processed->width,
                'height' => $processed->height,
                'bytes' => $processed->bytes,
                'sha256' => $processed->sha256,
                'alt_text' => $altText,
                'attribution' => $attribution !== '' ? $attribution : null,
                'license' => $license,
                'source_url' => $sourceUrl !== '' ? $sourceUrl : null,
            ]);
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($processed->derivatives);

            throw $exception;
        }
    }

    public function takedown(CatalogImage $image): void
    {
        $this->deleteFiles($image);

        $image->forceFill(['taken_down_at' => now()])->save();
    }

    public function deleteFiles(CatalogImage $image): void
    {
        $derivatives = $image->derivatives;

        if (is_array($derivatives)) {
            $this->deleteStoredFiles($derivatives);
        }

        if ($image->disk !== '' && $image->path !== '') {
            Storage::disk($image->disk)->delete($image->path);
        }
    }

    /**
     * @param  array<string, mixed>  $derivatives
     */
    private function deleteStoredFiles(array $derivatives): void
    {
        foreach ($derivatives as $derivative) {
            if (! is_array($derivative)
                || ! is_string($derivative['disk'] ?? null)
                || ! is_string($derivative['path'] ?? null)
                || $derivative['path'] === '') {
                continue;
            }

            Storage::disk($derivative['disk'])->delete($derivative['path']);
        }
    }

    private function process(UploadedFile $file, DeviceCatalogEntry $entry, string $kind): ProcessedCatalogImage
    {
        if ($file->getSize() > self::MAX_SOURCE_BYTES) {
            $this->invalid('The image must be 5 MiB or smaller.');
        }

        $sourcePath = $file->getRealPath();

        if ($sourcePath === false) {
            $this->invalid('The image could not be read.');
        }

        $info = @getimagesize($sourcePath);

        if ($info === false || ! in_array($info['mime'], self::ALLOWED_MIME_TYPES, true)) {
            $this->invalid('The image must be a JPEG, PNG, or WebP file.');
        }

        [$width, $height] = $info;

        if ($width < 1 || $height < 1) {
            $this->invalid('The image has invalid dimensions.');
        }

        if ($width > self::MAX_SOURCE_DIMENSION || $height > self::MAX_SOURCE_DIMENSION) {
            $this->invalid('The image must be 3,000 pixels or smaller in each dimension.');
        }

        $contents = file_get_contents($sourcePath);

        if ($contents === false) {
            $this->invalid('The image could not be read.');
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            $this->invalid('The image could not be decoded.');
        }

        $sha256 = hash('sha256', $contents);

        if (CatalogImage::query()
            ->where('catalog_entry_id', $entry->id)
            ->where('sha256', $sha256)
            ->exists()) {
            $this->invalid('This image is already attached to the catalog entry.');
        }

        $extension = match ($info['mime']) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $originalPath = "catalog-originals/{$entry->id}/{$sha256}.{$extension}";
        $public = $kind === CatalogImage::KIND_PRODUCT;
        $derivativeDisk = $public ? 'public' : 'local';
        $derivativePrefix = $public
            ? "catalog/{$entry->id}/{$sha256}"
            : "catalog-private/{$entry->id}/{$sha256}";

        $derivatives = [
            'original' => [
                'disk' => 'local',
                'path' => $originalPath,
                'mime_type' => $info['mime'],
                'bytes' => strlen($contents),
            ],
        ];

        try {
            if (! Storage::disk('local')->put($originalPath, $contents)) {
                $this->invalid('The original image could not be stored.');
            }

            $large = $this->encodeVariant(
                $source,
                $width,
                $height,
                640,
                self::MAX_640_BYTES,
                $derivativeDisk,
                "{$derivativePrefix}-640.webp",
            );
            $small = $this->encodeVariant(
                $source,
                $width,
                $height,
                128,
                self::MAX_128_BYTES,
                $derivativeDisk,
                "{$derivativePrefix}-128.webp",
            );

            $derivatives['640'] = $large;
            $derivatives['128'] = $small;
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($derivatives);

            throw $exception;
        } finally {
            imagedestroy($source);
        }

        return new ProcessedCatalogImage(
            disk: $derivativeDisk,
            path: $large['path'],
            derivatives: $derivatives,
            mimeType: 'image/webp',
            width: $large['width'],
            height: $large['height'],
            bytes: $large['bytes'],
            sha256: $sha256,
        );
    }

    /**
     * @return array{disk: string, path: string, width: int, height: int, bytes: int}
     */
    private function encodeVariant(
        mixed $source,
        int $sourceWidth,
        int $sourceHeight,
        int $maxDimension,
        int $maxBytes,
        string $disk,
        string $path,
    ): array {
        $scale = min(1, $maxDimension / max($sourceWidth, $sourceHeight));
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            $this->invalid('The image derivative could not be created.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        try {
            foreach ([82, 76, 70, 64, 58, 52, 46, 40] as $quality) {
                ob_start();
                $written = imagewebp($canvas, null, $quality);
                $bytes = (string) ob_get_clean();

                if ($written && strlen($bytes) <= $maxBytes) {
                    if (! Storage::disk($disk)->put($path, $bytes)) {
                        $this->invalid('The image derivative could not be stored.');
                    }

                    return [
                        'disk' => $disk,
                        'path' => $path,
                        'width' => $width,
                        'height' => $height,
                        'bytes' => strlen($bytes),
                    ];
                }
            }
        } finally {
            imagedestroy($canvas);
        }

        $this->invalid('The image could not be compressed below the size limit.');
    }

    private function validateMetadata(
        string $altText,
        ?string $attribution,
        string $license,
        ?string $sourceUrl,
    ): void {
        if ($altText === '' || mb_strlen($altText) > 200) {
            $this->invalid('Enter alt text of 200 characters or fewer.');
        }

        if ($attribution !== null && mb_strlen($attribution) > 300) {
            $this->invalid('Attribution must be 300 characters or fewer.');
        }

        if ($license === '' || mb_strlen($license) > 80) {
            $this->invalid('Enter a license or rights record of 80 characters or fewer.');
        }

        if ($sourceUrl !== null && $sourceUrl !== '') {
            $scheme = strtolower((string) parse_url($sourceUrl, PHP_URL_SCHEME));

            if (filter_var($sourceUrl, FILTER_VALIDATE_URL) === false
                || ! in_array($scheme, ['http', 'https'], true)) {
                $this->invalid('The source URL must be an HTTP or HTTPS URL.');
            }
        }

        if ($sourceUrl !== null && mb_strlen($sourceUrl) > 500) {
            $this->invalid('The source URL must be 500 characters or fewer.');
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'upload' => $message,
        ]);
    }
}
