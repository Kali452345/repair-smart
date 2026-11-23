<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProductionHostTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        parent::tearDown();
    }

    public function test_production_accepts_only_the_exact_configured_host(): void
    {
        $this->app->instance('env', 'production');
        config()->set('app.url', 'https://repairs.example.test');
        $this->get('https://repairs.example.test/login')->assertOk();
        $this->get('https://attacker.example.test/login')->assertStatus(400);
        $this->get('https://sub.repairs.example.test/login')->assertStatus(400);
    }
}
