<?php

namespace App\Http\Controllers;

use App\Models\CatalogImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogImagePreviewController extends Controller
{
    public function __invoke(CatalogImage $image): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user?->is_platform_admin, 403);
        abort_if($image->isTakenDown(), 404);

        $disk = Storage::disk($image->disk);

        abort_unless($disk->exists($image->path), 404);

        return $disk->response($image->path, null, [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'private, no-store',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
