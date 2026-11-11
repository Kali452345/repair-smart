<?php

namespace App\Filament\Platform\Resources\DeviceCatalog;

use App\Filament\Platform\Resources\DeviceCatalog\Pages\CreateDeviceCatalogEntry;
use App\Filament\Platform\Resources\DeviceCatalog\Pages\EditDeviceCatalogEntry;
use App\Filament\Platform\Resources\DeviceCatalog\Pages\ListDeviceCatalogEntries;
use App\Filament\Platform\Resources\DeviceCatalog\Schemas\DeviceCatalogForm;
use App\Filament\Platform\Resources\DeviceCatalog\Tables\DeviceCatalogTable;
use App\Models\DeviceCatalogEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DeviceCatalogResource extends Resource
{
    protected static ?string $model = DeviceCatalogEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $navigationLabel = 'Device catalog';

    protected static ?string $slug = 'device-catalog';

    protected static ?string $modelLabel = 'catalog entry';

    protected static ?string $recordTitleAttribute = 'model';

    public static function form(Schema $schema): Schema
    {
        return DeviceCatalogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeviceCatalogTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeviceCatalogEntries::route('/'),
            'create' => CreateDeviceCatalogEntry::route('/create'),
            'edit' => EditDeviceCatalogEntry::route('/{record}/edit'),
        ];
    }
}
