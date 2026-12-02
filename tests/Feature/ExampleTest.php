<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_guests_see_the_welcome_page(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSee(route('login'));
    }

    public function test_admins_are_redirected_to_the_dashboard_from_the_homepage(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_petugas_are_redirected_to_orders_from_the_homepage(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'petugas']))
            ->get('/')
            ->assertRedirect(route('orders.index'));
    }
}
