<?php

namespace App\Filament\Platform\Resources\CatalogImages\Schemas;

use App\Models\DeviceCatalogEntry;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CatalogImageForm
{
    public static function configure(Schema $schema, bool $withUpload = true): Schema
    {
        $components = [
            Select::make('catalog_entry_id')
                ->label('Device')
                ->relationship('entry', 'model')
                ->getOptionLabelFromRecordUsing(fn (DeviceCatalogEntry $record): string => trim($record->make.' '.$record->model.($record->variant ? " ({$record->variant})" : '')))
                ->searchable(['make', 'model', 'variant'])
                ->preload()
                ->required(),
            Select::make('kind')
                ->options([
                    'product' => 'Product photo',
                    'board' => 'Board photo (private)',
                    'other' => 'Other',
                ])
                ->required()
                ->helperText('Board photos stay on the private disk. Product photos may be published after review.'),
            TextInput::make('alt_text')
                ->required()
                ->maxLength(200),
            TextInput::make('attribution')
                ->maxLength(300)
                ->helperText('Photographer/source credit. Required for third-party images.'),
            TextInput::make('license')
                ->required()
                ->maxLength(80)
                ->helperText('For example shop-owned, CC BY 4.0, public domain, or written permission reference.'),
            TextInput::make('source_url')
                ->url()
                ->maxLength(500),
        ];

        if ($withUpload) {
            array_unshift($components, FileUpload::make('upload')
                ->label('Image')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->storeFiles(false)
                ->required()
                ->helperText('JPEG, PNG, or WebP up to 5 MiB and 3,000 px. Originals stay private; WebP derivatives are generated.')
                ->columnSpanFull());
        }

        return $schema->components($components);
    }
}
