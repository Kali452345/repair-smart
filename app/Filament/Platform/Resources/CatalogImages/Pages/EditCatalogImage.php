<?php

namespace App\Filament\Platform\Resources\CatalogImages\Pages;

use App\Catalog\CatalogImageProcessor;
use App\Filament\Platform\Resources\CatalogImages\CatalogImageResource;
use App\Models\CatalogImage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCatalogImage extends EditRecord
{
    protected static string $resource = CatalogImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview image')
                ->url(fn (CatalogImage $record): string => route('catalog-images.preview', $record))
                ->openUrlInNewTab()
                ->visible(fn (CatalogImage $record): bool => ! $record->isTakenDown()),
            Action::make('takedown')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('This deletes the original and every derivative. The metadata record remains for audit.')
                ->visible(fn (CatalogImage $record): bool => ! $record->isTakenDown())
                ->action(function (CatalogImage $record): void {
                    app(CatalogImageProcessor::class)->takedown($record);

                    Notification::make()
                        ->success()
                        ->title('Image taken down')
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
