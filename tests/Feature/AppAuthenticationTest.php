<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_app_pages(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/cctv')->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_access_app_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_login_page_does_not_prepopulate_default_credentials(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertDontSee('value="Admin"', false);
        $response->assertDontSee('value="admin123"', false);
    }
}
