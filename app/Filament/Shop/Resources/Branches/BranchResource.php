<?php

namespace App\Filament\Shop\Resources\Branches;

use App\Filament\Shop\Resources\Branches\Pages\CreateBranch;
use App\Filament\Shop\Resources\Branches\Pages\ListBranches;
use App\Filament\Shop\Resources\Branches\Schemas\BranchForm;
use App\Filament\Shop\Resources\Branches\Tables\BranchesTable;
use App\Models\Branch;
use App\Models\Shop;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Branches';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return BranchForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BranchesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $tenant = Filament::getTenant();

        abort_unless($tenant instanceof Shop, 404);

        return parent::getEloquentQuery()->where('shop_id', $tenant->id);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBranches::route('/'),
            'create' => CreateBranch::route('/create'),
        ];
    }
}
