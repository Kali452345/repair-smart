<?php

namespace App\Filament\Platform\Resources\CatalogImages;

use App\Filament\Platform\Resources\CatalogImages\Pages\CreateCatalogImage;
use App\Filament\Platform\Resources\CatalogImages\Pages\EditCatalogImage;
use App\Filament\Platform\Resources\CatalogImages\Pages\ListCatalogImages;
use App\Filament\Platform\Resources\CatalogImages\Schemas\CatalogImageForm;
use App\Filament\Platform\Resources\CatalogImages\Tables\CatalogImagesTable;
use App\Models\CatalogImage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CatalogImageResource extends Resource
{
    protected static ?string $model = CatalogImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Catalog images';

    protected static ?string $modelLabel = 'catalog image';

    public static function form(Schema $schema): Schema
    {
        $isEdit = request()->routeIs('filament.platform.resources.catalog-images.edit');

        return CatalogImageForm::configure($schema, ! $isEdit);
    }

    public static function table(Table $table): Table
    {
        return CatalogImagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCatalogImages::route('/'),
            'create' => CreateCatalogImage::route('/create'),
            'edit' => EditCatalogImage::route('/{record}/edit'),
        ];
    }
}
