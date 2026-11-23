<?php

namespace Tests\Feature;

use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogImportCommandTest extends TestCase
{
    use DatabaseTransactions;

    private string $bundleDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->bundleDirectory = storage_path('framework/testing/catalog-import-'.Str::uuid7()->toString());
        File::makeDirectory($this->bundleDirectory.'/images', 0777, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->bundleDirectory);

        parent::tearDown();
    }

    public function test_json_bundle_imports_drafts_idempotently_and_stores_images(): void
    {
        $this->writePng($this->bundleDirectory.'/images/demo.png');
        $this->writeBundle([
            'version' => 1,
            'entries' => [[
                'slug' => 'imported-demo-phone',
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Imported Demo',
                'variant' => '128 GB',
                'aliases' => ['Imported Alias'],
                'key_specs' => ['display' => '6.1 in'],
                'source' => 'Owner-verified physical device',
                'verified_at' => '2026-11-11',
                'images' => [[
                    'file' => 'images/demo.png',
                    'kind' => CatalogImage::KIND_PRODUCT,
                    'alt_text' => 'Imported Demo front view',
                    'attribution' => 'Shop photo',
                    'license' => 'shop-owned',
                ]],
            ]],
        ]);

        $this->assertSame(0, Artisan::call('catalog:import', ['path' => $this->bundleDirectory]));
        $this->assertStringContainsString('1 created', Artisan::output());

        $entry = DeviceCatalogEntry::query()->where('slug', 'imported-demo-phone')->sole();

        $this->assertSame(DeviceCatalogEntry::STATUS_DRAFT, $entry->status);
        $this->assertSame('Example', $entry->make);
        $this->assertSame(1, $entry->images()->count());
        $this->assertDatabaseHas('catalog_images', [
            'catalog_entry_id' => $entry->id,
            'kind' => CatalogImage::KIND_PRODUCT,
            'license' => 'shop-owned',
        ]);

        $this->assertSame(0, Artisan::call('catalog:import', ['path' => $this->bundleDirectory]));
        $this->assertStringContainsString('1 skipped', Artisan::output());
        $this->assertSame(1, $entry->images()->count());
    }

    public function test_dry_run_does_not_write_records(): void
    {
        $this->writeBundle([
            'version' => 1,
            'entries' => [[
                'slug' => 'dry-run-phone',
                'device_type' => 'phone',
                'make' => 'Example',
                'model' => 'Dry Run',
                'source' => 'Dry-run bundle',
            ]],
        ]);

        $this->assertSame(0, Artisan::call('catalog:import', [
            'path' => $this->bundleDirectory,
            '--dry-run' => true,
        ]));
        $this->assertStringContainsString('1 created', Artisan::output());
        $this->assertDatabaseMissing('device_catalog_entries', ['slug' => 'dry-run-phone']);
    }

    public function test_oem_starter_bundle_imports_as_drafts_and_never_republishes_retired_entries(): void
    {
        $path = database_path('catalog/starter/catalog.json');
        $this->assertSame(0, Artisan::call('catalog:import', ['path' => $path]));
        $this->assertStringContainsString('20 created', Artisan::output());
        $this->assertSame(12, DeviceCatalogEntry::where('device_type', 'phone')->count());
        $this->assertSame(8, DeviceCatalogEntry::where('device_type', 'laptop')->count());
        $this->assertSame(0, DeviceCatalogEntry::where('status', DeviceCatalogEntry::STATUS_PUBLISHED)->count());
        $entry = DeviceCatalogEntry::where('slug', 'apple-iphone-13')->sole();
        $this->assertNotNull($entry->source);
        $this->assertNotNull($entry->verified_at);
        $this->assertSame(0, $entry->images()->count());

        $entry->update(['status' => DeviceCatalogEntry::STATUS_RETIRED]);
        $this->assertSame(0, Artisan::call('catalog:import', ['path' => $path, '--update-drafts' => true]));
        $this->assertSame(DeviceCatalogEntry::STATUS_RETIRED, $entry->fresh()->status);
        $this->assertSame(20, DeviceCatalogEntry::count());
    }

    public function test_expanded_phone_bundle_validates_without_writing_or_fetching_remote_content(): void
    {
        $path = database_path('catalog/phone-focus/catalog.json');
        $bundle = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $this->assertGreaterThan(1000, count($bundle['entries']));
        $this->assertSame(0, Artisan::call('catalog:import', ['path' => $path, '--dry-run' => true]));
        $this->assertStringContainsString(count($bundle['entries']).' created', Artisan::output());
        $this->assertSame(0, DeviceCatalogEntry::count());
        foreach ($bundle['entries'] as $entry) {
            $this->assertLessThanOrEqual(40, mb_strlen($entry['model']));
            $this->assertSame([], $entry['images']);
        }
    }

    public function test_invalid_entry_fails_without_creating_a_record(): void
    {
        $this->writeBundle([
            'version' => 1,
            'entries' => [[
                'slug' => 'invalid-phone',
                'device_type' => 'toaster',
                'make' => 'Example',
                'model' => 'Invalid',
                'source' => 'Invalid bundle',
            ]],
        ]);

        $this->assertSame(1, Artisan::call('catalog:import', ['path' => $this->bundleDirectory]));
        $this->assertDatabaseMissing('device_catalog_entries', ['slug' => 'invalid-phone']);
    }

    public function test_csv_bundle_imports_a_draft_without_images(): void
    {
        $path = $this->bundleDirectory.'/catalog.csv';
        file_put_contents($path, implode("\n", [
            'slug,device_type,make,model,variant,aliases,key_specs,source,verified_at',
            'csv-phone,phone,Example,CSV Demo,64 GB,CSV Alias,"{""display"":""6.1 in""}",CSV source,2026-11-11',
        ])."\n");

        $this->assertSame(0, Artisan::call('catalog:import', ['path' => $path]));
        $this->assertDatabaseHas('device_catalog_entries', [
            'slug' => 'csv-phone',
            'status' => DeviceCatalogEntry::STATUS_DRAFT,
            'make' => 'Example',
            'model' => 'CSV Demo',
        ]);
    }

    /**
     * @param  array<string, mixed>  $bundle
     */
    private function writeBundle(array $bundle): void
    {
        file_put_contents(
            $this->bundleDirectory.'/catalog.json',
            json_encode($bundle, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );
    }

    private function writePng(string $path): void
    {
        $image = imagecreatetruecolor(400, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 240, 253, 250));
        imagepng($image, $path);
        imagedestroy($image);
    }
}
