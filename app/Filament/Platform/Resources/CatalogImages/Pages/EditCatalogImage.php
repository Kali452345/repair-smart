<?php

namespace App\Filament\Platform\Resources\CatalogImages\Pages;

use App\Filament\Platform\Resources\CatalogImages\CatalogImageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCatalogImage extends EditRecord
{
    protected static string $resource = CatalogImageResource::class;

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
