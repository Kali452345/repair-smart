<?php

namespace App\Filament\Platform\Resources\Shops\Pages;

use App\Filament\Platform\Resources\Shops\ShopResource;
use App\Shops\ShopProvisioner;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateShop extends CreateRecord
{
    protected static string $resource = ShopResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(ShopProvisioner::class)->provision(
            name: $data['name'],
            slug: $data['slug'],
            branchName: $data['branch_name'],
            actor: auth()->user(),
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Shop provisioned';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
