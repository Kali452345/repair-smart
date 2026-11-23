<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LocalAvatarProvider;
use Filament\Facades\Filament;
use Tests\TestCase;

class LocalAvatarProviderTest extends TestCase
{
    public function test_initials_are_local_and_user_text_cannot_inject_svg_markup(): void
    {
        $provider = new LocalAvatarProvider;
        $url = $provider->get(new User(['name' => '<script> &tag']));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $svg = base64_decode(substr($url, strlen('data:image/svg+xml;base64,')), true);
        $this->assertStringContainsString('&lt;&amp;', $svg);
        $this->assertStringNotContainsString('<script', $svg);
        $this->assertStringNotContainsString('https://', $url);
        foreach (['shop', 'platform'] as $panel) {
            $this->assertSame(LocalAvatarProvider::class, Filament::getPanel($panel)->getDefaultAvatarProvider());
        }
    }
}
