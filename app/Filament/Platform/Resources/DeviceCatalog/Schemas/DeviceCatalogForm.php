<?php

namespace App\Filament\Platform\Resources\DeviceCatalog\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DeviceCatalogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required()
                    ->maxLength(120)
                    ->rule('regex:/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit')
                    ->helperText('Immutable lowercase identifier, for example samsung-galaxy-a15.'),
                Select::make('device_type')
                    ->options([
                        'phone' => 'Phone',
                        'tablet' => 'Tablet',
                        'laptop' => 'Laptop',
                        'desktop' => 'Desktop',
                        'other' => 'Other',
                    ])
                    ->required(),
                TextInput::make('make')
                    ->required()
                    ->maxLength(40),
                TextInput::make('model')
                    ->required()
                    ->maxLength(80),
                TextInput::make('variant')
                    ->maxLength(80)
                    ->helperText('Optional storage/region variant, for example 128 GB or SM-A155F.'),
                TagsInput::make('aliases')
                    ->helperText('Alternative names or spellings used by staff.')
                    ->columnSpanFull(),
                KeyValue::make('key_specs')
                    ->keyLabel('Spec')
                    ->valueLabel('Value')
                    ->helperText('Bounded verified facts only, for example display, battery, or RAM.')
                    ->columnSpanFull(),
                Select::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'retired' => 'Retired',
                    ])
                    ->required(),
                TextInput::make('source')
                    ->required(fn (Get $get): bool => $get('status') === 'published')
                    ->maxLength(500)
                    ->helperText('Where the facts came from: physical device, OEM spec page, or owner verification.'),
                DateTimePicker::make('verified_at')
                    ->required(fn (Get $get): bool => $get('status') === 'published')
                    ->helperText('When the source and model variant were checked. Photos are optional.'),
            ]);
    }
}
