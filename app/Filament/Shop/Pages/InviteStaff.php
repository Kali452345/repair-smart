<?php

namespace App\Filament\Shop\Pages;

use App\Enums\MembershipRole;
use App\Invitations\InvitationIssuer;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopInvitation;
use App\Models\ShopInvitationBranch;
use App\Shops\StaffManager;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class InviteStaff extends Page
{
    protected static ?string $navigationLabel = 'Invite staff';

    protected static ?string $title = 'Invite staff';

    protected static ?string $slug = 'invite-staff';

    protected string $view = 'filament.shop.pages.invite-staff';

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public ?string $invitationUrl = null;

    public ?string $lastInvitedEmail = null;

    public ?string $lastInvitedRole = null;

    public ?string $lastInvitedBranches = null;

    public function mount(): void
    {
        $this->fillInitialForm();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->label('Staff email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                Select::make('role')
                    ->label('Staff role')
                    ->options([
                        'front_desk' => 'Front desk — intake and customer handoff',
                        'technician' => 'Technician — repair lookup and status updates',
                    ])
                    ->default(MembershipRole::FrontDesk->value)
                    ->required(),
                CheckboxList::make('branch_ids')
                    ->label('Authorized branches')
                    ->options(fn (): array => $this->branchOptions())
                    ->columns(['default' => 1, 'sm' => 2])
                    ->helperText('Choose at least one active branch where this staff member can sign in.')
                    ->required(),
            ])
            ->statePath('data');
    }

    public function issue(): void
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $data = $this->form->getState();
        $branchOptions = $this->branchOptions();
        $branchIds = $data['branch_ids'] ?? [];

        $manager = app(StaffManager::class);
        $isTech = $data['role'] === MembershipRole::Technician->value;
        $method = $isTech ? 'inviteTechnician' : 'inviteFrontDesk';
        $issued = $manager->{$method}(
            shop: $tenant,
            email: $data['email'],
            branchIds: $branchIds,
            actor: auth()->user(),
        );

        $this->invitationUrl = $issued->url();
        $this->lastInvitedEmail = (string) $data['email'];
        $this->lastInvitedRole = $isTech ? 'Technician' : 'Front desk';
        $this->lastInvitedBranches = implode(', ', array_values(array_intersect_key($branchOptions, array_flip($branchIds))));
        $this->fillInitialForm();

        Notification::make()
            ->success()
            ->title('Staff invitation created')
            ->send();
    }

    public function revokeInvitation(string $invitationId): void
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $invitation = app(TenantContext::class)->run(
            $tenant->id,
            fn () => ShopInvitation::query()
                ->where('shop_id', $tenant->id)
                ->whereIn('role', [MembershipRole::FrontDesk->value, MembershipRole::Technician->value])
                ->whereKey($invitationId)
                ->firstOrFail(),
        );

        app(InvitationIssuer::class)->revoke($invitation, auth()->user());

        Notification::make()
            ->success()
            ->title('Invitation revoked')
            ->send();
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function pendingInvitations(): array
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        return app(TenantContext::class)->run($tenant->id, function () use ($tenant): array {
            return ShopInvitation::query()
                ->where('shop_id', $tenant->id)
                ->whereIn('role', [MembershipRole::FrontDesk->value, MembershipRole::Technician->value])
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->with('branches.branch')
                ->orderByDesc('created_at')
                ->limit(15)
                ->get()
                ->map(fn (ShopInvitation $invitation): array => [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'role' => $invitation->role === MembershipRole::Technician ? 'Technician' : 'Front desk',
                    'branches' => $invitation->branches
                        ->map(fn (ShopInvitationBranch $pivot): ?string => $pivot->branch?->name)
                        ->filter()
                        ->implode(', ') ?: 'No branches',
                    'expires_at' => $invitation->expires_at->format('j M Y, H:i'),
                ])
                ->all();
        });
    }

    private function fillInitialForm(): void
    {
        $branches = $this->branchOptions();

        $this->form->fill([
            'role' => MembershipRole::FrontDesk->value,
            'branch_ids' => count($branches) === 1 ? [array_key_first($branches)] : [],
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function branchOptions(): array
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
}
