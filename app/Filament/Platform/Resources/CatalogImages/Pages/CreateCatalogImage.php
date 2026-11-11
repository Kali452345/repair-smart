<?php

namespace App\Filament\Platform\Resources\CatalogImages\Pages;

use App\Catalog\CatalogImageProcessor;
use App\Filament\Platform\Resources\CatalogImages\CatalogImageResource;
use App\Models\DeviceCatalogEntry;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class CreateCatalogImage extends CreateRecord
{
    protected static string $resource = CatalogImageResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $upload = $data['upload'] ?? null;

        if (is_array($upload)) {
            $upload = $upload[0] ?? null;
        }

        if (! $upload instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'upload' => 'Choose an image to upload.',
            ]);
        }

        $entry = DeviceCatalogEntry::query()->findOrFail($data['catalog_entry_id']);

        return app(CatalogImageProcessor::class)->store(
            file: $upload,
            entry: $entry,
            kind: (string) $data['kind'],
            altText: (string) $data['alt_text'],
            attribution: isset($data['attribution']) ? (string) $data['attribution'] : null,
            license: (string) $data['license'],
            sourceUrl: isset($data['source_url']) ? (string) $data['source_url'] : null,
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Catalog image stored';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
