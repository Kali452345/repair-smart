<?php

namespace App\Http\Controllers;

use App\Models\CatalogImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogImageController extends Controller
{
    public function __invoke(CatalogImage $image): StreamedResponse
    {
        abort_unless(
            $image->kind === CatalogImage::KIND_PRODUCT
            && $image->disk === 'public'
            && ! $image->isTakenDown()
            && Storage::disk('public')->exists($image->path),
            404,
        );

        return Storage::disk('public')->response($image->path, null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => '"'.$image->sha256.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
