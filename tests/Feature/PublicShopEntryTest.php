<?php

namespace Tests\Feature;

use App\Models\ShopSettings;
use App\Shops\BrandingManager;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class PublicShopEntryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_alpha_and_beta_render_their_own_brands(): void
    {
        $fixtures = TenantFixtures::create();

        $this->get('/s/alpha-repairs')
            ->assertOk()
            ->assertSee('Alpha Repairs')
            ->assertSee('#0F766E')
            ->assertDontSee('Beta Repairs')
            ->assertSee('Open the secure tracking link')
            ->assertSee('noindex, nofollow', false);

        $this->get('/s/beta-repairs')
            ->assertOk()
            ->assertSee('Beta Repairs')
            ->assertSee('#B45309')
            ->assertDontSee('Alpha Repairs');
    }

    public function test_brand_color_and_logo_updates_are_reflected_on_the_shop_entry(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');

        app(BrandingManager::class)->update(
            shop: $alpha,
            name: 'Alpha Repairs',
            brandColor: '#123ABC',
            logo: UploadedFile::fake()->image('alpha.png', 400, 200),
            actor: $fixtures->user('alpha_owner'),
        );

        $settings = app(TenantContext::class)->run(
            $alpha->id,
            fn () => ShopSettings::query()->where('shop_id', $alpha->id)->sole(),
        );

        $logoUrl = route('public.logo', ['shop' => $alpha->slug, 'digest' => $settings->logo_digest]);

        $this->get('/s/alpha-repairs')
            ->assertOk()
            ->assertSee('#123ABC')
            ->assertSee($logoUrl, false)
            ->assertSee('alt="Shop logo"', false)
            ->assertSee('max-w-[256px]', false);

        $this->get($logoUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_unknown_and_suspended_shops_return_a_generic_not_found(): void
    {
        $fixtures = TenantFixtures::create();

        $this->get('/s/missing-shop')
            ->assertNotFound()
            ->assertDontSee('Alpha Repairs');

        app(ShopLifecycle::class)->suspend(
            $fixtures->shop('alpha'),
            $fixtures->user('platform_admin'),
        );

        $this->get('/s/alpha-repairs')
            ->assertNotFound()
            ->assertDontSee('Alpha Repairs')
            ->assertDontSee('#0F766E');
    }
}
