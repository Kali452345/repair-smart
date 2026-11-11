<?php

namespace Tests\Feature;

use App\Catalog\CatalogImageProcessor;
use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CatalogImageProcessorTest extends TestCase
{
    use DatabaseTransactions;

    private DeviceCatalogEntry $entry;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->entry = DeviceCatalogEntry::create([
            'slug' => 'image-processor-phone',
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Processor Demo',
            'status' => DeviceCatalogEntry::STATUS_DRAFT,
        ]);
    }

    public function test_product_image_stores_public_derivatives_and_private_original(): void
    {
        $image = app(CatalogImageProcessor::class)->store(
            file: UploadedFile::fake()->image('phone.png', 800, 600),
            entry: $this->entry,
            kind: CatalogImage::KIND_PRODUCT,
            altText: 'Example Processor Demo front view',
            attribution: 'Shop photo',
            license: 'shop-owned',
            sourceUrl: null,
        );

        $this->assertSame('public', $image->disk);
        $this->assertSame('image/webp', $image->mime_type);
        $this->assertSame(640, $image->width);
        $this->assertSame(480, $image->height);
        $this->assertSame('shop-owned', $image->license);
        $this->assertSame('Shop photo', $image->attribution);
        $this->assertNotNull($image->derivatives);

        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($image->derivatives['128']['path']);
        Storage::disk('local')->assertExists($image->derivatives['original']['path']);
        $this->assertSame(128, $image->derivatives['128']['width']);
        $this->assertSame(640, $image->derivatives['640']['width']);
    }

    public function test_board_image_stays_on_the_private_disk(): void
    {
        $image = app(CatalogImageProcessor::class)->store(
            file: UploadedFile::fake()->image('board.jpg', 900, 700),
            entry: $this->entry,
            kind: CatalogImage::KIND_BOARD,
            altText: 'Main board top view',
            attribution: 'Technician photo',
            license: 'shop-owned',
            sourceUrl: null,
        );

        $this->assertSame('local', $image->disk);
        Storage::disk('local')->assertExists($image->path);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_takedown_removes_files_but_keeps_the_metadata_row(): void
    {
        $image = app(CatalogImageProcessor::class)->store(
            file: UploadedFile::fake()->image('phone.png', 400, 400),
            entry: $this->entry,
            kind: CatalogImage::KIND_PRODUCT,
            altText: 'Takedown demo',
            attribution: null,
            license: 'shop-owned',
            sourceUrl: null,
        );

        $original = $image->derivatives['original']['path'];

        app(CatalogImageProcessor::class)->takedown($image);

        $this->assertNotNull($image->fresh()->taken_down_at);
        Storage::disk('public')->assertMissing($image->path);
        Storage::disk('local')->assertMissing($original);
        $this->assertDatabaseHas('catalog_images', ['id' => $image->id]);
    }

    public function test_deleting_the_row_removes_remaining_files(): void
    {
        $image = app(CatalogImageProcessor::class)->store(
            file: UploadedFile::fake()->image('phone.png', 300, 300),
            entry: $this->entry,
            kind: CatalogImage::KIND_PRODUCT,
            altText: 'Delete demo',
            attribution: null,
            license: 'shop-owned',
            sourceUrl: null,
        );

        $path = $image->path;
        $original = $image->derivatives['original']['path'];
        $image->delete();

        Storage::disk('public')->assertMissing($path);
        Storage::disk('local')->assertMissing($original);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(CatalogImageProcessor::class)->store(
            file: UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            entry: $this->entry,
            kind: CatalogImage::KIND_PRODUCT,
            altText: 'Not an image',
            attribution: null,
            license: 'shop-owned',
            sourceUrl: null,
        );
    }
}
