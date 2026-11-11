<?php

namespace App\Filament\Platform\Resources\DeviceCatalog\Pages;

use App\Filament\Platform\Resources\DeviceCatalog\DeviceCatalogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDeviceCatalogEntries extends ListRecords
{
    protected static string $resource = DeviceCatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
