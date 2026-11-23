<?php

namespace App\Filament\Shop\Pages;

use App\Audit\AuditLogger;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
                    ->live(onBlur: true)
                    ->helperText('Used as the accent bar and badge border on your public tracking page. Choose a rich color with strong contrast against ivory (#F7F8F3).')
                    ->required(),
                FileUpload::make('logo')
                    ->label('Replace or upload logo')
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

    public function removeLogo(): void
    {
        $tenant = Filament::getTenant();
        abort_unless($tenant instanceof Shop, 404);

        $oldPath = DB::transaction(function () use ($tenant): ?string {
            return app(TenantContext::class)->run($tenant->id, function () use ($tenant): ?string {
                $settings = ShopSettingsModel::query()
                    ->where('shop_id', $tenant->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldPath = $settings->logo_path;

                if ($oldPath === null && $settings->logo_digest === null) {
                    return null;
                }

                $settings->logo_digest = null;
                $settings->logo_path = null;
                $settings->revision++;
                $settings->save();

                app(AuditLogger::class)->record(
                    action: 'shop.branding.updated',
                    shop: $tenant,
                    actor: auth()->user(),
                    targetType: 'shop',
                    targetId: $tenant->id,
                    changedFields: ['logo', 'revision'],
                    summary: 'Removed shop logo.',
                );

                return $oldPath;
            });
        });

        if (is_string($oldPath) && $oldPath !== '') {
            Storage::disk('public')->delete($oldPath);
        }

        $this->form->fill($this->formState());

        Notification::make()
            ->success()
            ->title('Logo removed')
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

    public function previewShopName(): string
    {
        $name = trim((string) ($this->data['name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        $tenant = Filament::getTenant();

        return $tenant instanceof Shop ? $tenant->name : 'Your Shop';
    }

    public function previewBrandColor(): string
    {
        $color = strtoupper(trim((string) ($this->data['brand_color'] ?? '')));

        return preg_match('/^#[0-9A-F]{6}$/', $color) === 1 ? $color : '#0F766E';
    }

    /**
     * @return array{ratio: float, low_contrast: bool}
     */
    public function brandContrastInfo(): array
    {
        $hex = ltrim($this->previewBrandColor(), '#');
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;

        $linear = static fn (float $c): float => $c <= 0.03928
            ? $c / 12.92
            : (($c + 0.055) / 1.055) ** 2.4;

        $lum = 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
        $ivoryLum = 0.935; // Approximate luminance of #F7F8F3
        $ratio = ($ivoryLum + 0.05) / ($lum + 0.05);

        if ($lum > $ivoryLum) {
            $ratio = ($lum + 0.05) / ($ivoryLum + 0.05);
        }

        return [
            'ratio' => round($ratio, 2),
            'low_contrast' => $ratio < 3.0,
        ];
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
