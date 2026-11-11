<?php

namespace App\Filament\Platform\Resources\DeviceCatalog\Tables;

use App\Models\DeviceCatalogEntry;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeviceCatalogTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('make')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('model')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('device_type')
                    ->label('Type')
                    ->badge()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        DeviceCatalogEntry::STATUS_PUBLISHED => 'success',
                        DeviceCatalogEntry::STATUS_RETIRED => 'gray',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('images_count')
                    ->counts('images')
                    ->label('Images'),
                TextColumn::make('verified_at')
                    ->dateTime()
                    ->placeholder('Not verified')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('publish')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (DeviceCatalogEntry $record): bool => $record->status !== DeviceCatalogEntry::STATUS_PUBLISHED)
                    ->action(function (DeviceCatalogEntry $record): void {
                        if (blank($record->source) || $record->images()->whereNull('taken_down_at')->count() === 0) {
                            Notification::make()
                                ->danger()
                                ->title('Add a source and at least one active image before publishing.')
                                ->send();

                            return;
                        }

                        $record->update([
                            'status' => DeviceCatalogEntry::STATUS_PUBLISHED,
                            'verified_at' => $record->verified_at ?? now(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Catalog entry published')
                            ->send();
                    }),
                Action::make('retire')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (DeviceCatalogEntry $record): bool => $record->status === DeviceCatalogEntry::STATUS_PUBLISHED)
                    ->action(function (DeviceCatalogEntry $record): void {
                        $record->update(['status' => DeviceCatalogEntry::STATUS_RETIRED]);

                        Notification::make()
                            ->success()
                            ->title('Catalog entry retired')
                            ->send();
                    }),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Deleting removes the catalog entry and its image files. Existing device records keep their text snapshot and lose only the optional link.'),
            ])
            ->defaultSort('make');
    }
}
