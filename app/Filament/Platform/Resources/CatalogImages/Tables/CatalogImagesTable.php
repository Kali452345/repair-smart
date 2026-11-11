<?php

namespace App\Filament\Platform\Resources\CatalogImages\Tables;

use App\Catalog\CatalogImageProcessor;
use App\Models\CatalogImage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CatalogImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entry.make')
                    ->label('Make')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('entry.model')
                    ->label('Device')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kind')
                    ->badge()
                    ->color(fn (string $state): string => $state === CatalogImage::KIND_BOARD ? 'warning' : 'gray'),
                TextColumn::make('alt_text')
                    ->label('Alt text')
                    ->limit(40)
                    ->searchable(),
                TextColumn::make('license')
                    ->badge()
                    ->limit(24),
                TextColumn::make('bytes')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => number_format($state).' B'),
                TextColumn::make('taken_down_at')
                    ->label('Status')
                    ->placeholder('Active')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('preview')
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
                DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
