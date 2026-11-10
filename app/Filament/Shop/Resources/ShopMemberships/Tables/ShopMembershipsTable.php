<?php

namespace App\Filament\Shop\Resources\ShopMemberships\Tables;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Shops\StaffManager;
use App\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class ShopMembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('role')
                    ->badge(),
                IconColumn::make('enabled')
                    ->boolean()
                    ->label('Enabled'),
                TextColumn::make('branch_grants')
                    ->label('Branches')
                    ->state(fn (ShopMembership $record): string => $record->role === MembershipRole::Owner
                        ? 'All active branches'
                        : (string) $record->branchGrants()->where('enabled', true)->count()),
            ])
            ->recordActions([
                Action::make('manageBranches')
                    ->label('Manage branches')
                    ->visible(fn (ShopMembership $record): bool => $record->role === MembershipRole::FrontDesk)
                    ->schema([
                        Select::make('branch_ids')
                            ->label('Authorized branches')
                            ->multiple()
                            ->options(fn (): array => self::branchOptions()),
                    ])
                    ->fillForm(fn (ShopMembership $record): array => [
                        'branch_ids' => $record->branchGrants()->where('enabled', true)->pluck('branch_id')->all(),
                    ])
                    ->action(function (ShopMembership $record, array $data, Action $action): void {
                        try {
                            app(StaffManager::class)->syncGrants(
                                membership: $record,
                                branchIds: $data['branch_ids'] ?? [],
                                actor: auth()->user(),
                            );
                        } catch (ValidationException $exception) {
                            self::notifyValidationError($exception);
                            $action->halt();
                        }
                    })
                    ->successNotificationTitle('Branch grants updated'),
                Action::make('deactivateMembership')
                    ->label('Deactivate')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ShopMembership $record): bool => $record->enabled)
                    ->action(function (ShopMembership $record, Action $action): void {
                        try {
                            app(StaffManager::class)->setMembershipEnabled($record, false, auth()->user());
                        } catch (ValidationException $exception) {
                            self::notifyValidationError($exception);
                            $action->halt();
                        }
                    })
                    ->successNotificationTitle('Membership deactivated'),
                Action::make('reactivateMembership')
                    ->label('Reactivate')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ShopMembership $record): bool => ! $record->enabled)
                    ->action(function (ShopMembership $record): void {
                        app(StaffManager::class)->setMembershipEnabled($record, true, auth()->user());
                    })
                    ->successNotificationTitle('Membership reactivated'),
            ])
            ->defaultSort('created_at');
    }

    /**
     * @return array<string, string>
     */
    private static function branchOptions(): array
    {
        $tenant = Filament::getTenant();

        abort_unless($tenant instanceof Shop, 404);

        return app(TenantContext::class)->run(
            $tenant->id,
            fn () => Branch::query()
                ->where('active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        );
    }

    private static function notifyValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->danger()
            ->title($exception->validator->errors()->first())
            ->send();
    }
}
