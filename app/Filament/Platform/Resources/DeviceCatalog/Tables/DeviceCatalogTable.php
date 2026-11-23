<?php

namespace App\Filament\Platform\Resources\DeviceCatalog\Tables;

use App\Models\DeviceCatalogEntry;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
                    ->sortable()
                    ->wrap(),
                TextColumn::make('variant')
                    ->placeholder('—')
                    ->searchable()
                    ->wrap(),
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
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        DeviceCatalogEntry::STATUS_DRAFT => 'Draft',
                        DeviceCatalogEntry::STATUS_PUBLISHED => 'Published',
                        DeviceCatalogEntry::STATUS_RETIRED => 'Retired',
                    ]),
                SelectFilter::make('device_type')
                    ->label('Type')
                    ->options([
                        'phone' => 'Phone',
                        'tablet' => 'Tablet',
                        'laptop' => 'Laptop',
                        'desktop' => 'Desktop',
                        'other' => 'Other',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('publish')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Confirm that you have checked the source and model variant. Photos are optional; any added photos require their own license review.')
                    ->schema(fn (DeviceCatalogEntry $record): array => blank($record->source)
                        ? [
                            TextInput::make('source')
                                ->label('Verification source')
                                ->required()
                                ->maxLength(500)
                                ->helperText('Record where these facts came from before publishing.'),
                        ]
                        : [])
                    ->visible(fn (DeviceCatalogEntry $record): bool => $record->status !== DeviceCatalogEntry::STATUS_PUBLISHED)
                    ->action(function (DeviceCatalogEntry $record, array $data): void {
                        $source = filled($data['source'] ?? null)
                            ? (string) $data['source']
                            : $record->source;

                        if (blank($source)) {
                            Notification::make()
                                ->danger()
                                ->title('Add a source before publishing.')
                                ->send();

                            return;
                        }

                        $record->update([
                            'source' => $source,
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
            ->emptyStateHeading('No catalog entries yet')
            ->emptyStateDescription('Add verified devices or import catalog records for counter search.')
            ->stackedOnMobile()
            ->defaultSort('make');
    }
}
