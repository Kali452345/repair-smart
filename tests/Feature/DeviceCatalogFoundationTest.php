<?php

namespace Tests\Feature;

use App\Models\CatalogImage;
use App\Models\Customer;
use App\Models\Device;
use App\Models\DeviceCatalogEntry;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class DeviceCatalogFoundationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_direct_model_writes_cannot_publish_unverified_data(): void
    {
        $entry = DeviceCatalogEntry::create([
            'slug' => 'unverified-direct',
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Unverified',
            'status' => DeviceCatalogEntry::STATUS_DRAFT,
        ]);

        try {
            $entry->update(['status' => DeviceCatalogEntry::STATUS_PUBLISHED]);
            $this->fail('Unverified publication must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('source', $exception->errors());
            $this->assertArrayHasKey('verified_at', $exception->errors());
        }

        $this->assertSame(DeviceCatalogEntry::STATUS_DRAFT, $entry->fresh()->status);
    }

    public function test_catalog_is_global_and_device_text_snapshot_is_not_rewritten(): void
    {
        $fixtures = TenantFixtures::create();
        $shop = $fixtures->shop('alpha');
        $entry = DeviceCatalogEntry::create([
            'slug' => 'catalog-foundation-phone',
            'device_type' => 'phone',
            'make' => 'Original Make',
            'model' => 'Original Model',
            'variant' => '128 GB',
            'aliases' => ['Original Alias'],
            'key_specs' => ['display' => '6.1 in', 'battery' => '4000 mAh'],
            'status' => DeviceCatalogEntry::STATUS_PUBLISHED,
            'source' => 'Owner-verified physical device',
            'verified_at' => now(),
        ]);

        $image = CatalogImage::create([
            'catalog_entry_id' => $entry->id,
            'kind' => CatalogImage::KIND_PRODUCT,
            'disk' => 'public',
            'path' => 'catalog/example.webp',
            'mime_type' => 'image/webp',
            'width' => 640,
            'height' => 640,
            'bytes' => 1234,
            'sha256' => hash('sha256', 'catalog-foundation-image'),
            'alt_text' => 'Original Make Original Model front view',
            'attribution' => 'Shop photo',
            'license' => 'Owned by shop',
        ]);

        $device = app(TenantContext::class)->run($shop->id, function () use ($shop, $entry): Device {
            $customer = Customer::factory()->create([
                'shop_id' => $shop->id,
                'name' => 'Catalog Foundation Customer',
            ]);

            return Device::factory()->forCustomer($customer)->create([
                'catalog_device_id' => $entry->id,
                'device_type' => 'phone',
                'make' => 'Original Make',
                'model' => 'Original Model',
            ]);
        });

        $entry->update([
            'make' => 'Renamed Make',
            'model' => 'Renamed Model',
            'status' => DeviceCatalogEntry::STATUS_RETIRED,
        ]);

        $fresh = app(TenantContext::class)->run(
            $shop->id,
            fn (): Device => Device::query()->whereKey($device->id)->sole(),
        );

        $this->assertSame('Original Make', $fresh->make);
        $this->assertSame('Original Model', $fresh->model);
        $this->assertSame($entry->id, $fresh->catalog_device_id);
        $this->assertTrue($fresh->catalogDevice?->is($entry));
        $this->assertSame(1, $entry->images()->count());
        $this->assertSame(1, $image->fresh()->entry->images()->count());

        // Global reference data is readable without a tenant context; this is
        // intentional and distinct from shop-scoped customer/repair data.
        $this->assertSame(1, DeviceCatalogEntry::query()->whereKey($entry->id)->count());
    }

    public function test_deleting_a_catalog_entry_nulls_the_optional_device_link_only(): void
    {
        $fixtures = TenantFixtures::create();
        $shop = $fixtures->shop('alpha');
        $entry = DeviceCatalogEntry::create([
            'slug' => 'catalog-foundation-delete-'.Str::lower(Str::random(8)),
            'device_type' => 'laptop',
            'make' => 'Example',
            'model' => 'Delete Demo',
            'status' => DeviceCatalogEntry::STATUS_PUBLISHED,
            'source' => 'Test fixture',
            'verified_at' => now(),
        ]);

        $device = app(TenantContext::class)->run($shop->id, function () use ($shop, $entry): Device {
            $customer = Customer::factory()->create([
                'shop_id' => $shop->id,
                'name' => 'Catalog Delete Customer',
            ]);

            return Device::factory()->forCustomer($customer)->create([
                'catalog_device_id' => $entry->id,
                'device_type' => 'laptop',
                'make' => 'Example',
                'model' => 'Delete Demo',
            ]);
        });

        $entry->delete();

        $fresh = app(TenantContext::class)->run(
            $shop->id,
            fn (): Device => Device::query()->whereKey($device->id)->sole(),
        );

        $this->assertNull($fresh->catalog_device_id);
        $this->assertSame('Example', $fresh->make);
        $this->assertSame('Delete Demo', $fresh->model);
    }
}
