<?php

namespace App\Filament\Platform\Resources\DeviceCatalog\Pages;

use App\Filament\Platform\Resources\DeviceCatalog\DeviceCatalogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeviceCatalogEntry extends CreateRecord
{
    protected static string $resource = DeviceCatalogResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Catalog entry created as a draft';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
