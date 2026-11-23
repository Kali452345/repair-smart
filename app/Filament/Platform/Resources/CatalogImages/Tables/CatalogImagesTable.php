<?php

namespace App\Filament\Platform\Resources\CatalogImages\Tables;

use App\Catalog\CatalogImageProcessor;
use App\Models\CatalogImage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CatalogImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('preview_thumbnail')
                    ->label('Image')
                    ->state(fn (CatalogImage $record): ?string => $record->isTakenDown()
                        ? null
                        : route('catalog-images.preview', $record))
                    ->checkFileExistence(false)
                    ->square()
                    ->imageHeight(44),
                TextColumn::make('entry.make')
                    ->label('Make')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('entry.model')
                    ->label('Device')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('kind')
                    ->badge()
                    ->color(fn (string $state): string => $state === CatalogImage::KIND_BOARD ? 'warning' : 'gray'),
                TextColumn::make('alt_text')
                    ->label('Alt text')
                    ->limit(40)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('license')
                    ->badge()
                    ->limit(24),
                TextColumn::make('bytes')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => number_format($state).' B')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('taken_down_at')
                    ->label('Status')
                    ->placeholder('Active')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->options([
                        CatalogImage::KIND_PRODUCT => 'Product photo',
                        CatalogImage::KIND_BOARD => 'Board photo (private)',
                        CatalogImage::KIND_OTHER => 'Other',
                    ]),
                TernaryFilter::make('taken_down_at')
                    ->label('Availability')
                    ->nullable()
                    ->trueLabel('Taken down only')
                    ->falseLabel('Active only'),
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
            ->emptyStateHeading('No catalog images yet')
            ->emptyStateDescription('Upload reviewed product or board photos attached to a device catalog entry.')
            ->stackedOnMobile()
            ->defaultSort('created_at', 'desc');
    }
}
