<?php

namespace App\Filament\Platform\Resources\Shops\Tables;

use App\Models\Shop;
use App\Shops\ShopLifecycle;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ShopsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('slug')
                    ->searchable(),
                IconColumn::make('enabled')
                    ->boolean()
                    ->label('Enabled'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('enabled')
                    ->label('Status')
                    ->trueLabel('Enabled shops')
                    ->falseLabel('Suspended shops'),
            ])
            ->recordActions([
                Action::make('publicPage')
                    ->label('Public page')
                    ->url(fn (?Shop $record): string => $record?->slug ? route('public.shop', ['shopSlug' => $record->slug]) : '#')
                    ->openUrlInNewTab()
                    ->visible(fn (?Shop $record): bool => (bool) $record?->enabled && filled($record?->slug)),
                Action::make('suspend')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Suspending blocks staff sign-in and hides public tracking pages while keeping all shop data intact.')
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
            ->emptyStateHeading('No shops provisioned yet')
            ->emptyStateDescription('Create the first shop to provision its default branch, workflow, and settings.')
            ->stackedOnMobile()
            ->defaultSort('name');
    }
}
