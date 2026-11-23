<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_public_landing_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Repair Smart')
            ->assertSee('Good repairs.')
            ->assertSee('Open repair counter');
    }

    public function test_the_liveness_endpoint_loads(): void
    {
        $this->get('/up')->assertOk();
    }
}
