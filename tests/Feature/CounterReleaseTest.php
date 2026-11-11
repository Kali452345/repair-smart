<?php

namespace Tests\Feature;

use Tests\TestCase;

class CounterReleaseTest extends TestCase
{
    private ?string $path = null;

    protected function tearDown(): void
    {
        if ($this->path !== null && is_file($this->path)) {
            unlink($this->path);
        }

        parent::tearDown();
    }

    public function test_release_metadata_is_served_with_conditional_headers(): void
    {
        $this->path = tempnam(sys_get_temp_dir(), 'counter-release-');
        file_put_contents($this->path, json_encode([
            'release' => 'sha256-test',
            'shell_url' => '/counter',
            'api_version' => 'v1',
            'assets' => [],
            'total_bytes' => 0,
        ], JSON_THROW_ON_ERROR));

        config()->set('counter.release_path', $this->path);

        $response = $this->get('/counter/release.json')
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertHeader('cache-control', 'no-cache, private')
            ->assertJsonPath('release', 'sha256-test');

        $etag = $response->headers->get('etag');
        $lastModified = $response->headers->get('last-modified');

        $this->assertIsString($etag);
        $this->assertIsString($lastModified);

        $this->get('/counter/release.json', ['If-None-Match' => $etag])
            ->assertStatus(304)
            ->assertContent('');

        $this->get('/counter/release.json', ['If-Modified-Since' => $lastModified])
            ->assertStatus(304)
            ->assertContent('');
    }

    public function test_missing_release_metadata_returns_not_found(): void
    {
        config()->set('counter.release_path', sys_get_temp_dir().'/missing-counter-release.json');

        $this->get('/counter/release.json')->assertNotFound();
    }
}
