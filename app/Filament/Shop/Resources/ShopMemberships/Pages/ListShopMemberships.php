<?php

namespace App\Filament\Shop\Resources\ShopMemberships\Pages;

use App\Filament\Shop\Resources\ShopMemberships\ShopMembershipResource;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListShopMemberships extends ListRecords
{
    protected static string $resource = ShopMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('inviteStaff')
                ->label('Invite staff')
                ->url(route('filament.shop.pages.invite-staff', [
                    'tenant' => Filament::getTenant()->slug,
                ])),
        ];
    }
}
