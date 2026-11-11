<?php

namespace App\Filament\Platform\Resources\DeviceCatalog\Pages;

use App\Filament\Platform\Resources\DeviceCatalog\DeviceCatalogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDeviceCatalogEntry extends EditRecord
{
    protected static string $resource = DeviceCatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
