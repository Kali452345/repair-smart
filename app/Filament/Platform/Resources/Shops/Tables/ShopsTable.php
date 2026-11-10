<?php

namespace App\Filament\Platform\Resources\Shops\Tables;

use App\Models\Shop;
use App\Shops\ShopLifecycle;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShopsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->searchable(),
                IconColumn::make('enabled')
                    ->boolean()
                    ->label('Enabled'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('suspend')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Shop $record): bool => $record->enabled)
                    ->action(function (Shop $record): void {
                        app(ShopLifecycle::class)->suspend($record, auth()->user());
                    })
                    ->successNotificationTitle('Shop suspended'),
                Action::make('reactivate')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Shop $record): bool => ! $record->enabled)
                    ->action(function (Shop $record): void {
                        app(ShopLifecycle::class)->reactivate($record, auth()->user());
                    })
                    ->successNotificationTitle('Shop reactivated'),
            ])
            ->defaultSort('name');
    }
}
