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
            ->assertDontSee('customer')
            ->assertDontSee('token');
    }
}
