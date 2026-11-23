<?php

namespace Tests\Feature;

use Tests\TestCase;

class CounterShellTest extends TestCase
{
    public function test_counter_shell_is_public_and_data_free(): void
    {
        $this->get('/counter')
            ->assertOk()
            ->assertSee('Repair Smart Counter')
            ->assertSee('id="counter-root"', false)
            ->assertSee('data-state="loading"', false)
            ->assertSee('noindex, nofollow', false)
            ->assertSee('rel="manifest"', false)
            ->assertSee('/counter/manifest.webmanifest', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('<dialog id="repair-smart-install"', false)
            ->assertSee('data-install-native', false)
            ->assertSee('data-counter-offline', false)
            ->assertSee('data-offline-status', false)
            ->assertSee('data-offline-retry', false)
            ->assertSee('Preparing offline…', false)
            ->assertSee('data-counter-update', false)
            ->assertSee('data-update-status', false)
            ->assertSee('data-update-accept', false)
            ->assertSee('data-update-dismiss', false)
            ->assertSee('Add to Home screen', false)
            ->assertDontSee('customer')
            ->assertDontSee('token');
    }

    public function test_counter_manifest_keeps_auth_navigation_in_the_app_with_stable_install_identity(): void
    {
        $response = $this->get('/counter/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('content-type', 'application/manifest+json');

        $manifest = $response->json();

        $this->assertIsArray($manifest);
        $this->assertSame('/counter', $manifest['id']);
        $this->assertSame('/counter', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-cache'));
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#142F25', $manifest['theme_color']);
        $this->assertSame('#f5f5f4', $manifest['background_color']);
        $this->assertSame('Repair Smart Counter', $manifest['name']);

        foreach ([192, 512] as $size) {
            $any = collect($manifest['icons'])->first(
                fn (array $icon): bool => $icon['sizes'] === "{$size}x{$size}" && $icon['purpose'] === 'any',
            );
            $maskable = collect($manifest['icons'])->first(
                fn (array $icon): bool => $icon['sizes'] === "{$size}x{$size}" && $icon['purpose'] === 'maskable',
            );

            $this->assertNotNull($any, "Missing any {$size} icon");
            $this->assertNotNull($maskable, "Missing maskable {$size} icon");
            $this->assertSame("/pwa/icons/icon-{$size}.png", $any['src']);
            $this->assertSame("/pwa/icons/maskable-{$size}.png", $maskable['src']);
        }

        foreach ([
            'icon-192.png' => 192,
            'icon-512.png' => 512,
            'maskable-192.png' => 192,
            'maskable-512.png' => 512,
            'apple-touch-icon-180.png' => 180,
        ] as $file => $size) {
            $path = public_path('pwa/icons/'.$file);

            $this->assertFileExists($path);
            $dimensions = getimagesize($path);

            $this->assertIsArray($dimensions);
            $this->assertSame($size, $dimensions[0], $file.' width');
            $this->assertSame($size, $dimensions[1], $file.' height');
            $this->assertSame('image/png', $dimensions['mime'], $file.' type');
        }
    }
}
