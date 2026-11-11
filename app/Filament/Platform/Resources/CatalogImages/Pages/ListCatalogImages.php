<?php

namespace App\Filament\Platform\Resources\CatalogImages\Pages;

use App\Filament\Platform\Resources\CatalogImages\CatalogImageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCatalogImages extends ListRecords
{
    protected static string $resource = CatalogImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
