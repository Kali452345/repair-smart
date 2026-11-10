<?php

namespace App\Filament\Shop\Resources\Branches\Pages;

use App\Filament\Shop\Resources\Branches\BranchResource;
use App\Models\Shop;
use App\Shops\BranchManager;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBranch extends CreateRecord
{
    protected static string $resource = BranchResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        return app(BranchManager::class)->create(
            shop: $tenant,
            name: $data['name'],
            actor: auth()->user(),
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Branch created';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
