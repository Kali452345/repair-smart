<?php

namespace App\Filament\Shop\Pages;

use App\Models\Branch;
use App\Models\Shop;
use App\Shops\StaffManager;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class InviteStaff extends Page
{
    protected static ?string $navigationLabel = 'Invite staff';

    protected static ?string $title = 'Invite front-desk staff';

    protected static ?string $slug = 'invite-staff';

    protected string $view = 'filament.shop.pages.invite-staff';

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public ?string $invitationUrl = null;

    public function mount(): void
    {
        $this->form->fill();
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
                Select::make('branch_ids')
                    ->label('Authorized branches')
                    ->multiple()
                    ->options(fn (): array => $this->branchOptions())
                    ->required(),
            ])
            ->statePath('data');
    }

    public function issue(): void
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $data = $this->form->getState();

        $issued = app(StaffManager::class)->inviteFrontDesk(
            shop: $tenant,
            email: $data['email'],
            branchIds: $data['branch_ids'] ?? [],
            actor: auth()->user(),
        );

        $this->invitationUrl = $issued->url();
        $this->form->fill();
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
