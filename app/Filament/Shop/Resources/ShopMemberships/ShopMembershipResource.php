<?php

namespace App\Filament\Shop\Resources\ShopMemberships;

use App\Filament\Shop\Resources\ShopMemberships\Pages\ListShopMemberships;
use App\Filament\Shop\Resources\ShopMemberships\Tables\ShopMembershipsTable;
use App\Models\Shop;
use App\Models\ShopMembership;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShopMembershipResource extends Resource
{
    protected static ?string $model = ShopMembership::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Staff';

    protected static ?string $recordTitleAttribute = 'id';

    public static function getEloquentQuery(): Builder
    {
        $tenant = Filament::getTenant();

        abort_unless($tenant instanceof Shop, 404);

        return parent::getEloquentQuery()
            ->where('shop_id', $tenant->id)
            ->with(['user', 'branchGrants.branch']);
    }

    public static function table(Table $table): Table
    {
        return ShopMembershipsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopMemberships::route('/'),
        ];
    }
}
