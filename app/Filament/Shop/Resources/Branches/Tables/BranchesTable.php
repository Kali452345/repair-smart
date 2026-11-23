<?php

namespace App\Filament\Shop\Resources\Branches\Tables;

use App\Models\Branch;
use App\Shops\BranchManager;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                IconColumn::make('active')
                    ->boolean()
                    ->label('Active'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('active')
                    ->label('Status')
                    ->trueLabel('Active branches')
                    ->falseLabel('Inactive branches'),
            ])
            ->recordActions([
                Action::make('rename')
                    ->visible(fn (Branch $record): bool => $record->active)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(80),
                    ])
                    ->fillForm(fn (Branch $record): array => ['name' => $record->name])
                    ->action(function (Branch $record, array $data, Action $action): void {
                        try {
                            app(BranchManager::class)->rename($record, $data['name'], auth()->user());
                        } catch (ValidationException $exception) {
                            self::notifyValidationError($exception);
                            $action->halt();
                        }
                    })
                    ->successNotificationTitle('Branch renamed'),
                Action::make('deactivate')
                    ->label('Deactivate')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Deactivating a branch stops staff from selecting it at the counter. Existing repair history remains preserved.')
                    ->visible(fn (Branch $record): bool => $record->active)
                    ->action(function (Branch $record, Action $action): void {
                        try {
                            app(BranchManager::class)->deactivate($record, auth()->user());
                        } catch (ValidationException $exception) {
                            self::notifyValidationError($exception);
                            $action->halt();
                        }
                    })
                    ->successNotificationTitle('Branch deactivated'),
                Action::make('reactivate')
                    ->label('Reactivate')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Branch $record): bool => ! $record->active)
                    ->action(function (Branch $record, Action $action): void {
                        try {
                            app(BranchManager::class)->reactivate($record, auth()->user());
                        } catch (ValidationException $exception) {
                            self::notifyValidationError($exception);
                            $action->halt();
                        }
                    })
                    ->successNotificationTitle('Branch reactivated'),
            ])
            ->emptyStateHeading('No branches yet')
            ->emptyStateDescription('Create your first shop branch so staff can check in repairs.')
            ->stackedOnMobile()
            ->defaultSort('name');
    }

    private static function notifyValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->danger()
            ->title($exception->validator->errors()->first())
            ->send();
    }
}
