<?php

namespace App\Filament\Platform\Resources\Shops\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShopForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(80),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(40)
                    ->rule('regex:/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true)
                    ->helperText('Immutable lowercase identifier used in public and shop URLs.'),
                TextInput::make('branch_name')
                    ->label('First branch')
                    ->required()
                    ->maxLength(80),
            ]);
    }
}
