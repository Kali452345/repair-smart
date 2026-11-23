<?php

namespace App\Filament\Shop\Resources\ShopMemberships\Tables;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Shops\StaffManager;
use App\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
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
                    ->searchable()
                    ->wrap(),
                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (MembershipRole|string $state): string => match ($state instanceof MembershipRole ? $state : MembershipRole::tryFrom($state)) {
                        MembershipRole::Owner => 'Owner',
                        MembershipRole::FrontDesk => 'Front desk',
                        MembershipRole::Technician => 'Technician',
                        default => (string) $state,
                    }),
                IconColumn::make('enabled')
                    ->boolean()
                    ->label('Enabled'),
                TextColumn::make('branch_grants')
                    ->label('Branches')
                    ->wrap()
                    ->state(function (ShopMembership $record): string {
                        if ($record->role === MembershipRole::Owner) {
                            return 'All active branches';
                        }

                        $names = $record->branchGrants
                            ->where('enabled', true)
                            ->filter(fn (MembershipBranchGrant $grant): bool => (bool) $grant->branch?->active)
                            ->map(fn (MembershipBranchGrant $grant): ?string => $grant->branch?->name)
                            ->filter()
                            ->sort()
                            ->values();

                        return $names->isNotEmpty()
                            ? $names->implode(', ')
                            : 'None assigned';
                    }),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options([
                        MembershipRole::Owner->value => 'Owner',
                        MembershipRole::FrontDesk->value => 'Front desk',
                        MembershipRole::Technician->value => 'Technician',
                    ]),
                TernaryFilter::make('enabled')
                    ->label('Access')
                    ->trueLabel('Enabled only')
                    ->falseLabel('Deactivated only'),
            ])
            ->recordActions([
                Action::make('manageBranches')
                    ->label('Manage branches')
                    ->visible(fn (ShopMembership $record): bool => $record->role->usesBranchGrants())
                    ->schema([
                        CheckboxList::make('branch_ids')
                            ->label('Authorized branches')
                            ->options(fn (): array => self::branchOptions())
                            ->columns(1)
                            ->helperText('Saving with no branches selected removes counter access for this staff member.'),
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
                    ->modalDescription('Deactivating immediately prevents this member from accessing this shop.')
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
                    ->action(function (ShopMembership $record, Action $action): void {
                        try {
                            app(StaffManager::class)->setMembershipEnabled($record, true, auth()->user());
                        } catch (ValidationException $exception) {
                            self::notifyValidationError($exception);
                            $action->halt();
                        }
                    })
                    ->successNotificationTitle('Membership reactivated'),
            ])
            ->emptyStateHeading('No staff members yet')
            ->emptyStateDescription('Use Invite staff to add front-desk or technician team members.')
            ->stackedOnMobile()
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
