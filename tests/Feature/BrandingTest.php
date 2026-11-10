<?php

namespace Tests\Feature;

use App\Filament\Shop\Pages\ShopSettings as ShopSettingsPage;
use App\Models\AuditEvent;
use App\Models\ShopSettings;
use App\Shops\BrandingManager;
use App\Shops\ShopLifecycle;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_update_name_and_color_and_revision_increments(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');

        $settings = app(BrandingManager::class)->update(
            shop: $alpha,
            name: 'Alpha Repairs Updated',
            brandColor: '#123ABC',
            actor: $owner,
        );

        $this->assertSame('Alpha Repairs Updated', $alpha->fresh()->name);
        $this->assertSame('#123ABC', $settings->brand_color);
        $this->assertSame(2, $settings->revision);
        $this->assertNull($settings->logo_digest);

        $audit = AuditEvent::query()->where('action', 'shop.branding.updated')->sole();
        $this->assertSame(['name', 'brand_color', 'revision'], $audit->changed_fields);
        $this->assertSame($owner->id, $audit->actor_user_id);
    }

    public function test_logo_is_reencoded_as_a_bounded_webp_derivative_and_served_publicly(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $logo = UploadedFile::fake()->image('logo.png', 800, 400);

        $settings = app(BrandingManager::class)->update(
            shop: $alpha,
            name: 'Alpha Repairs',
            brandColor: '#0F766E',
            logo: $logo,
            actor: $owner,
        );

        $this->assertNotNull($settings->logo_digest);
        $this->assertSame(64, strlen($settings->logo_digest));
        $this->assertNotNull($settings->logo_path);
        $this->assertTrue(Storage::disk('public')->exists($settings->logo_path));
        $this->assertLessThanOrEqual(32 * 1024, Storage::disk('public')->size($settings->logo_path));

        $bytes = Storage::disk('public')->get($settings->logo_path);
        $info = getimagesizefromstring($bytes);

        $this->assertNotFalse($info);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertLessThanOrEqual(256, $info[0]);
        $this->assertLessThanOrEqual(256, $info[1]);
        $this->assertSame(2, $settings->revision);

        $url = route('public.logo', [
            'shop' => $alpha->slug,
            'digest' => $settings->logo_digest,
        ]);

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeaderContains('Cache-Control', 'immutable')
            ->assertHeaderContains('Cache-Control', 'max-age=31536000')
            ->assertHeader('ETag', '"'.$settings->logo_digest.'"')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('public.logo', [
            'shop' => $alpha->slug,
            'digest' => str_repeat('0', 64),
        ]))->assertNotFound();

        $this->get(route('public.logo', [
            'shop' => $fixtures->shop('beta')->slug,
            'digest' => $settings->logo_digest,
        ]))->assertNotFound();

        app(ShopLifecycle::class)->suspend($alpha, $owner);

        $this->get($url)->assertNotFound();
    }

    public function test_png_jpeg_and_webp_logos_are_reencoded(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $manager = app(BrandingManager::class);

        foreach (['png', 'jpg', 'webp'] as $extension) {
            $settings = $manager->update(
                shop: $alpha,
                name: 'Alpha Repairs',
                brandColor: '#0F766E',
                logo: UploadedFile::fake()->image("logo.{$extension}", 400, 200),
                actor: $owner,
            );

            $bytes = Storage::disk('public')->get($settings->logo_path);
            $info = getimagesizefromstring($bytes);

            $this->assertNotFalse($info);
            $this->assertSame('image/webp', $info['mime']);
            $this->assertLessThanOrEqual(32 * 1024, strlen($bytes));
        }
    }

    public function test_replacing_a_logo_removes_the_previous_derivative(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $manager = app(BrandingManager::class);

        $first = $manager->update($alpha, 'Alpha Repairs', '#0F766E', UploadedFile::fake()->image('one.png', 400, 400), $owner);
        $oldPath = $first->logo_path;

        $second = $manager->update($alpha, 'Alpha Repairs', '#0F766E', UploadedFile::fake()->image('two.png', 300, 150), $owner);

        $this->assertNotSame($oldPath, $second->logo_path);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertTrue(Storage::disk('public')->exists($second->logo_path));
        $this->assertSame(3, $second->revision);
    }

    public function test_oversized_or_invalid_logos_are_rejected(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $manager = app(BrandingManager::class);

        try {
            $manager->update($alpha, 'Alpha Repairs', '#0F766E', UploadedFile::fake()->image('huge.png', 3000, 100), $owner);
            $this->fail('Expected oversized dimensions to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('logo', $exception->errors());
        }

        try {
            $manager->update($alpha, 'Alpha Repairs', '#0F766E', UploadedFile::fake()->image('large.png', 100, 100)->size(3000), $owner);
            $this->fail('Expected oversized file bytes to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('logo', $exception->errors());
        }

        try {
            $manager->update($alpha, 'Alpha Repairs', '#0F766E', UploadedFile::fake()->create('notes.txt', 1, 'text/plain'), $owner);
            $this->fail('Expected an invalid image type to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('logo', $exception->errors());
        }

        $invalidImages = [
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->createWithContent('disguised.png', 'This is not an image.'),
            UploadedFile::fake()->createWithContent('corrupt.png', "\x89PNG\r\n\x1a\nbroken"),
        ];

        foreach ($invalidImages as $invalidImage) {
            try {
                $manager->update($alpha, 'Alpha Repairs', '#0F766E', $invalidImage, $owner);
                $this->fail('Expected invalid image bytes to be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('logo', $exception->errors());
            }
        }

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $this->assertSame(1, ShopSettings::query()->where('shop_id', $alpha->id)->value('revision'));
        });
    }

    public function test_storage_failure_leaves_existing_branding_unchanged(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $failureRoot = storage_path('framework/testing/public-failure-'.str_repeat('x', 8));

        file_put_contents($failureRoot, 'not a directory');

        config(['filesystems.disks.public.root' => $failureRoot]);
        Storage::forgetDisk('public');

        try {
            try {
                app(BrandingManager::class)->update(
                    shop: $alpha,
                    name: 'Changed Name',
                    brandColor: '#112233',
                    logo: UploadedFile::fake()->image('logo.png', 100, 100),
                    actor: $owner,
                );
                $this->fail('Expected the storage failure to bubble up.');
            } catch (\Throwable) {
                // The output is deliberately empty; the directory root is a file.
            }

            $this->assertSame('Alpha Repairs', $alpha->fresh()->name);

            app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
                $settings = ShopSettings::query()->where('shop_id', $alpha->id)->sole();

                $this->assertSame('#0F766E', $settings->brand_color);
                $this->assertSame(1, $settings->revision);
                $this->assertNull($settings->logo_digest);
            });
        } finally {
            @unlink($failureRoot);
            Storage::forgetDisk('public');
        }
    }

    public function test_owner_settings_page_and_save_action_work(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/settings')
            ->assertOk()
            ->assertSee('Save branding');

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($alpha);

        Livewire::test(ShopSettingsPage::class)
            ->fillForm([
                'name' => 'Alpha Brand',
                'brand_color' => '#224466',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Alpha Brand', $alpha->fresh()->name);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $settings = ShopSettings::query()->where('shop_id', $alpha->id)->sole();

            $this->assertSame('#224466', $settings->brand_color);
            $this->assertSame(2, $settings->revision);
        });
    }
}
