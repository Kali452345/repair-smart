<?php

namespace Tests\Feature;

use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class CounterCatalogApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_authenticated_staff_only_see_published_catalog_entries(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $published = $this->entry('published-phone', DeviceCatalogEntry::STATUS_PUBLISHED, [
            'make' => 'Example',
            'model' => 'Published Phone',
            'aliases' => ['Alias Search'],
        ]);
        $image = $this->imageFor($published);
        $this->entry('draft-phone', DeviceCatalogEntry::STATUS_DRAFT);
        $this->entry('retired-phone', DeviceCatalogEntry::STATUS_RETIRED);

        $response = $this->actingAs($owner)
            ->getJson('/api/counter/v1/catalog')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.aliases.0', 'Alias Search')
            ->assertJsonPath('data.0.image.url', route('catalog-images.show', $image))
            ->assertJsonPath('meta.count', 1);

        $this->assertStringContainsString('/catalog-images/', (string) $response->json('data.0.image.url'));
    }

    public function test_catalog_search_type_filter_and_limit_are_bounded(): void
    {
        $fixtures = TenantFixtures::create();
        $owner = $fixtures->user('alpha_owner');
        $this->entry('search-phone', DeviceCatalogEntry::STATUS_PUBLISHED, [
            'make' => 'Example',
            'model' => 'Search Phone',
            'aliases' => ['Alias Search'],
        ]);
        $this->entry('search-laptop', DeviceCatalogEntry::STATUS_PUBLISHED, [
            'device_type' => 'laptop',
            'make' => 'Example',
            'model' => 'Search Laptop',
        ]);
        $this->entry('other-phone', DeviceCatalogEntry::STATUS_PUBLISHED, [
            'make' => 'Other',
            'model' => 'Different',
        ]);

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/catalog?q=Alias')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.model', 'Search Phone');

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/catalog?type=laptop')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.model', 'Search Laptop');

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/catalog?limit=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.limit', 1);

        $this->actingAs($owner)
            ->getJson('/api/counter/v1/catalog?limit=100')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }

    public function test_board_only_entries_have_no_public_image_and_platform_only_users_are_denied(): void
    {
        $fixtures = TenantFixtures::create();
        $entry = $this->entry('board-only-phone', DeviceCatalogEntry::STATUS_PUBLISHED);
        $this->imageFor($entry, CatalogImage::KIND_BOARD);

        $this->actingAs($fixtures->user('alpha_main_desk'))
            ->getJson('/api/counter/v1/catalog')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.image', null);

        $this->actingAs($fixtures->user('platform_admin'))
            ->getJson('/api/counter/v1/catalog')
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/counter/v1/catalog')->assertUnauthorized();
    }

    public function test_pages_and_word_or_model_code_search_reach_entries_beyond_the_first_fifty(): void
    {
        $fixtures = TenantFixtures::create();
        for ($index = 0; $index < 55; $index++) {
            $this->entry('page-phone-'.$index, DeviceCatalogEntry::STATUS_PUBLISHED, [
                'make' => 'Samsung',
                'model' => sprintf('Review %03d', $index),
                'key_specs' => ['model codes' => 'SM-REVIEW'.$index],
            ]);
        }
        foreach (['Infinix', 'TECNO', 'itel', 'Apple'] as $make) {
            $this->entry('page-'.strtolower($make), DeviceCatalogEntry::STATUS_PUBLISHED, ['make' => $make]);
        }
        $this->actingAs($fixtures->user('alpha_owner'));
        $first = $this->getJson('/api/counter/v1/catalog?limit=50')->assertOk()
            ->assertJsonCount(50, 'data')->assertJsonPath('meta.total', 59)->assertJsonPath('meta.has_more', true);
        $second = $this->getJson('/api/counter/v1/catalog?limit=50&offset=50')->assertOk()
            ->assertJsonCount(9, 'data')->assertJsonPath('meta.has_more', false)->assertJsonPath('meta.offset', 50);
        $this->assertCount(5, array_unique(array_column($first->json('data'), 'make')));
        $this->assertSame([], array_values(array_intersect(array_column($first->json('data'), 'id'), array_column($second->json('data'), 'id'))));

        foreach (['Samsung Review 054', '054 Samsung', 'SM-REVIEW54'] as $term) {
            $this->getJson('/api/counter/v1/catalog?limit=50&q='.urlencode($term))
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.model', 'Review 054');
        }
        $this->getJson('/api/counter/v1/catalog?q=%25')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/counter/v1/catalog?offset=-1')->assertUnprocessable();
        $this->getJson('/api/counter/v1/catalog?offset=10001')->assertUnprocessable();
    }

    public function test_product_images_are_public_but_board_or_taken_down_images_are_not(): void
    {
        $fixtures = TenantFixtures::create();
        $entry = $this->entry('image-phone', DeviceCatalogEntry::STATUS_PUBLISHED);
        $product = $this->imageFor($entry);
        $board = $this->imageFor($entry, CatalogImage::KIND_BOARD);

        $this->get(route('catalog-images.show', $product))
            ->assertOk()
            ->assertHeader('content-type', 'image/webp');

        $this->get(route('catalog-images.show', $board))->assertNotFound();

        $product->forceFill(['taken_down_at' => now()])->save();

        $this->get(route('catalog-images.show', $product))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function entry(string $slug, string $status, array $overrides = []): DeviceCatalogEntry
    {
        return DeviceCatalogEntry::create(array_merge([
            'slug' => $slug,
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => ucfirst(str_replace('-', ' ', $slug)),
            'status' => $status,
            'source' => 'Test fixture',
            'verified_at' => now(),
        ], $overrides));
    }

    private function imageFor(DeviceCatalogEntry $entry, string $kind = CatalogImage::KIND_PRODUCT): CatalogImage
    {
        $bytes = 'image-'.$entry->id.'-'.$kind;
        $path = "catalog/{$entry->id}/".hash('sha256', $bytes).'.webp';
        $disk = $kind === CatalogImage::KIND_PRODUCT ? 'public' : 'local';

        Storage::disk($disk)->put($path, $bytes);

        return CatalogImage::create([
            'catalog_entry_id' => $entry->id,
            'kind' => $kind,
            'disk' => $disk,
            'path' => $path,
            'derivatives' => [],
            'mime_type' => 'image/webp',
            'width' => 640,
            'height' => 480,
            'bytes' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'alt_text' => 'Catalog test image',
            'license' => 'shop-owned',
        ]);
    }
}
