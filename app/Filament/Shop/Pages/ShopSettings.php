<?php

namespace App\Filament\Shop\Pages;

use App\Models\Shop;
use App\Models\ShopSettings as ShopSettingsModel;
use App\Shops\BrandingManager;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class ShopSettings extends Page
{
    protected static ?string $navigationLabel = 'Shop settings';

    protected static ?string $title = 'Shop settings';

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.shop.pages.shop-settings';

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->formState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(80),
                ColorPicker::make('brand_color')
                    ->required(),
                FileUpload::make('logo')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->storeFiles(false)
                    ->helperText('JPEG, PNG, or WebP up to 2 MiB and 2,048 px. The public logo is a sanitized 256 px WebP derivative.'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $data = $this->form->getState();

        try {
            app(BrandingManager::class)->update(
                shop: $tenant,
                name: $data['name'],
                brandColor: $data['brand_color'],
                logo: $data['logo'] ?? null,
                actor: auth()->user(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            Notification::make()
                ->danger()
                ->title('Branding could not be saved.')
                ->send();

            return;
        }

        $this->form->fill($this->formState());

        Notification::make()
            ->success()
            ->title('Branding updated')
            ->send();
    }

    public function currentLogoUrl(): ?string
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $settings = $this->settings($tenant);

        return $settings?->logo_digest
            ? route('public.logo', ['shop' => $tenant->slug, 'digest' => $settings->logo_digest])
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formState(): array
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $settings = $this->settings($tenant);

        return [
            'name' => $tenant->name,
            'brand_color' => $settings?->brand_color ?? '#0F766E',
            'logo' => null,
        ];
    }

    private function settings(Shop $shop): ?ShopSettingsModel
    {
        return app(TenantContext::class)->run(
            $shop->id,
            fn () => ShopSettingsModel::query()->where('shop_id', $shop->id)->first(),
        );
    }
}
