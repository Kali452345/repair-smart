<?php

namespace Tests\Feature;

use Tests\TestCase;

class CounterServiceWorkerTest extends TestCase
{
    public function test_counter_service_worker_is_served_with_counter_scope(): void
    {
        $this->get('/counter/sw.js')
            ->assertOk()
            ->assertHeader('content-type', 'application/javascript; charset=UTF-8')
            ->assertHeader('cache-control', 'no-cache, private')
            ->assertHeader('service-worker-allowed', '/counter')
            ->assertSee('repair-smart-counter-shell-', false)
            ->assertSee('repair-smart-counter-assets-v1', false)
            ->assertSee('repair-smart-counter-meta-v1', false)
            ->assertSee('/counter/active-release.json', false)
            ->assertSee('/counter/staged-release/', false)
            ->assertSee("self.addEventListener('install'", false)
            ->assertSee('RETRY_CACHE', false)
            ->assertSee('STAGE_UPDATE', false)
            ->assertSee('ACTIVATE_UPDATE', false);
    }

    public function test_public_counter_directory_does_not_shadow_the_app_route(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('counter'));
        $this->get('/counter')->assertOk();
    }

    public function test_public_pwa_files_never_issue_session_or_csrf_cookies(): void
    {
        foreach (['/counter', '/counter/sw.js', '/counter/release.json', '/counter/manifest.webmanifest'] as $path) {
            $response = $this->get($path)->assertOk()->assertHeader('X-Request-Id');
            $this->assertSame([], $response->headers->getCookies(), $path.' must stay stateless');
            $this->post($path)->assertMethodNotAllowed();
        }
    }
}
