<?php

namespace App\Shops;

use App\Models\Shop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LogoProcessor
{
    private const MAX_SOURCE_BYTES = 2 * 1024 * 1024;

    private const MAX_SOURCE_DIMENSION = 2048;

    private const MAX_DERIVATIVE_DIMENSION = 256;

    private const MAX_DERIVATIVE_BYTES = 32 * 1024;

    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function process(UploadedFile $file, Shop $shop): ProcessedLogo
    {
        if ($file->getSize() > self::MAX_SOURCE_BYTES) {
            throw ValidationException::withMessages([
                'logo' => 'The logo must be 2 MiB or smaller.',
            ]);
        }

        $sourcePath = $file->getRealPath();

        if ($sourcePath === false) {
            throw ValidationException::withMessages([
                'logo' => 'The logo could not be read.',
            ]);
        }

        $info = @getimagesize($sourcePath);

        if ($info === false || ! in_array($info['mime'], self::ALLOWED_MIME_TYPES, true)) {
            throw ValidationException::withMessages([
                'logo' => 'The logo must be a JPEG, PNG, or WebP image.',
            ]);
        }

        [$width, $height] = $info;

        if ($width > self::MAX_SOURCE_DIMENSION || $height > self::MAX_SOURCE_DIMENSION) {
            throw ValidationException::withMessages([
                'logo' => 'The logo must be 2,048 pixels or smaller in each dimension.',
            ]);
        }

        $contents = file_get_contents($sourcePath);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'logo' => 'The logo could not be read.',
            ]);
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw ValidationException::withMessages([
                'logo' => 'The logo could not be decoded.',
            ]);
        }

        $temporaryPath = 'tmp/shop-logos/'.Str::uuid7()->toString().'.'.match ($info['mime']) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        Storage::disk('local')->put($temporaryPath, $contents);

        try {
            return $this->encodeDerivative($source, $width, $height, $shop);
        } finally {
            Storage::disk('local')->delete($temporaryPath);
            imagedestroy($source);
        }
    }

    private function encodeDerivative(mixed $source, int $sourceWidth, int $sourceHeight, Shop $shop): ProcessedLogo
    {
        foreach ([self::MAX_DERIVATIVE_DIMENSION, 192, 160, 128, 112, 96, 80, 64] as $maxDimension) {
            $scale = min(1, $maxDimension / max($sourceWidth, $sourceHeight));
            $width = max(1, (int) round($sourceWidth * $scale));
            $height = max(1, (int) round($sourceHeight * $scale));

            $canvas = imagecreatetruecolor($width, $height);

            if ($canvas === false) {
                continue;
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);
            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

            foreach ([82, 76, 70, 64, 58, 52, 46] as $quality) {
                ob_start();
                $written = imagewebp($canvas, null, $quality);
                $bytes = (string) ob_get_clean();

                if ($written && strlen($bytes) <= self::MAX_DERIVATIVE_BYTES) {
                    imagedestroy($canvas);

                    return $this->store($shop, $bytes, $width, $height);
                }
            }

            imagedestroy($canvas);
        }

        throw ValidationException::withMessages([
            'logo' => 'The logo could not be compressed below 32 KiB.',
        ]);
    }

    private function store(Shop $shop, string $bytes, int $width, int $height): ProcessedLogo
    {
        $digest = hash('sha256', $bytes);
        $path = "shop-logos/{$shop->id}/{$digest}.webp";

        if (! Storage::disk('public')->put($path, $bytes)) {
            throw ValidationException::withMessages([
                'logo' => 'The logo derivative could not be stored.',
            ]);
        }

        return new ProcessedLogo(
            path: $path,
            digest: $digest,
            width: $width,
            height: $height,
            bytes: strlen($bytes),
        );
    }
}
