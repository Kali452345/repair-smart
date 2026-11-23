<?php

namespace App\Filament\Platform\Pages;

use App\Enums\MembershipRole;
use App\Invitations\InvitationIssuer;
use App\Models\Shop;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class InviteOwner extends Page
{
    protected static ?string $navigationLabel = 'Invite owner';

    protected static ?string $title = 'Invite owner';

    protected static ?string $slug = 'invite-owner';

    protected string $view = 'filament.platform.pages.invite-owner';

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public ?string $invitationUrl = null;

    public ?string $lastInvitedEmail = null;

    public ?string $lastInvitedShop = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('shop_id')
                    ->label('Shop')
                    ->options(fn () => Shop::query()
                        ->where('enabled', true)
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                TextInput::make('email')
                    ->label('Owner email')
                    ->email()
                    ->required()
                    ->maxLength(255),
            ])
            ->statePath('data');
    }

    public function issue(): void
    {
        $data = $this->form->getState();
        $shop = Shop::query()->findOrFail($data['shop_id']);

        $issued = app(InvitationIssuer::class)->issue(
            shop: $shop,
            role: MembershipRole::Owner,
            email: $data['email'],
            creator: auth()->user(),
        );

        $this->invitationUrl = $issued->url();
        $this->lastInvitedEmail = (string) $data['email'];
        $this->lastInvitedShop = $shop->name;
        $this->form->fill();

        Notification::make()
            ->success()
            ->title('Owner invitation created')
            ->send();
    }
}
