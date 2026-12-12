<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_support_response_page_returns_a_successful_response(): void
    {
        $response = $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->get('/respuesta_soporte');

        $response->assertStatus(200);
    }
}
