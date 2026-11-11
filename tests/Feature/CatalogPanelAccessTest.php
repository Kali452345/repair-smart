<?php

namespace Tests\Feature;

use App\Filament\Platform\Resources\CatalogImages\Pages\CreateCatalogImage;
use App\Filament\Platform\Resources\DeviceCatalog\Pages\CreateDeviceCatalogEntry;
use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class CatalogPanelAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_platform_admin_can_open_catalog_curation_pages(): void
    {
        $fixtures = TenantFixtures::create();
        $admin = $fixtures->user('platform_admin');

        $this->actingAs($admin)
            ->get('/platform/device-catalog')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/platform/device-catalog/create')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/platform/catalog-images')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/platform/catalog-images/create')
            ->assertOk();

        $this->assertTrue(Gate::forUser($admin)->allows('create', DeviceCatalogEntry::class));
        $this->assertTrue(Gate::forUser($admin)->allows('create', CatalogImage::class));
    }

    public function test_owner_and_front_desk_cannot_open_catalog_curation_pages(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');

        foreach ([$owner, $desk] as $actor) {
            $this->actingAs($actor)
                ->get('/platform/device-catalog')
                ->assertForbidden();

            $this->actingAs($actor)
                ->get('/platform/catalog-images')
                ->assertForbidden();

            $this->assertFalse(Gate::forUser($actor)->allows('create', DeviceCatalogEntry::class));
            $this->assertFalse(Gate::forUser($actor)->allows('create', CatalogImage::class));
        }
    }

    public function test_platform_admin_can_create_catalog_entry_and_image_through_the_panel(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $fixtures = TenantFixtures::create();
        $admin = $fixtures->user('platform_admin');

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('platform'));

        Livewire::test(CreateDeviceCatalogEntry::class)
            ->fillForm([
                'slug' => 'panel-created-phone',
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Panel Demo',
                'variant' => '128 GB',
                'aliases' => ['Panel Alias'],
                'key_specs' => ['display' => '6.1 in'],
                'status' => DeviceCatalogEntry::STATUS_DRAFT,
                'source' => 'Owner-verified physical device',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $entry = DeviceCatalogEntry::query()->where('slug', 'panel-created-phone')->sole();

        Livewire::test(CreateCatalogImage::class)
            ->fillForm([
                'catalog_entry_id' => $entry->id,
                'kind' => CatalogImage::KIND_PRODUCT,
                'upload' => UploadedFile::fake()->image('panel-phone.png', 800, 600),
                'alt_text' => 'Panel Demo front view',
                'attribution' => 'Shop photo',
                'license' => 'shop-owned',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('catalog_images', [
            'catalog_entry_id' => $entry->id,
            'kind' => CatalogImage::KIND_PRODUCT,
            'license' => 'shop-owned',
        ]);
    }

    public function test_image_preview_is_platform_admin_only(): void
    {
        Storage::fake('public');
        $fixtures = TenantFixtures::create();
        $admin = $fixtures->user('platform_admin');
        $owner = $fixtures->user('alpha_owner');
        $entry = DeviceCatalogEntry::create([
            'slug' => 'preview-phone',
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Preview Demo',
            'status' => DeviceCatalogEntry::STATUS_DRAFT,
        ]);
        Storage::disk('public')->put('catalog/preview.webp', 'fake-image-bytes');
        $image = CatalogImage::create([
            'catalog_entry_id' => $entry->id,
            'kind' => CatalogImage::KIND_PRODUCT,
            'disk' => 'public',
            'path' => 'catalog/preview.webp',
            'derivatives' => [],
            'mime_type' => 'image/webp',
            'width' => 640,
            'height' => 480,
            'bytes' => 16,
            'sha256' => hash('sha256', 'fake-image-bytes'),
            'alt_text' => 'Preview demo',
            'license' => 'shop-owned',
        ]);

        $this->actingAs($owner)
            ->get(route('catalog-images.preview', $image))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('catalog-images.preview', $image))
            ->assertOk()
            ->assertHeader('x-content-type-options', 'nosniff');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('cache-control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('cache-control'));

        $image->forceFill(['taken_down_at' => now()])->save();

        $this->actingAs($admin)
            ->get(route('catalog-images.preview', $image))
            ->assertNotFound();
    }
}
