<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_access_user_management_page(): void
    {
        $superadmin = User::factory()->create([
            'nama' => 'Super Admin',
            'email' => 'superadmin-test@example.com',
            'role' => 'superadmin',
            'status_aktif' => true,
        ]);
        User::factory()->create([
            'nama' => 'Operator',
            'status_aktif' => true,
        ]);

        $response = $this->actingAs($superadmin)->get('/users');

        $response->assertStatus(200);
        $response->assertSee('Kelola User');
        $response->assertSee('Super Admin');
        $response->assertSee('statusConfirmationModal', false);
        $response->assertSee('data-next-status="Nonaktifkan"', false);
        $response->assertDontSee('Ubah status akun ini?', false);
    }

    public function test_non_superadmin_cannot_access_user_management_page(): void
    {
        $user = User::factory()->create([
            'nama' => 'Admin',
            'email' => 'admin-test@example.com',
            'role' => 'admin',
            'status_aktif' => true,
        ]);

        $response = $this->actingAs($user)->get('/users');

        $response->assertStatus(403);
    }

    public function test_superadmin_can_activate_and_deactivate_a_user(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'status_aktif' => true,
        ]);
        $user = User::factory()->create([
            'status_aktif' => true,
        ]);

        $this->actingAs($superadmin)
            ->patch("/users/{$user->id}/toggle-status")
            ->assertRedirect(route('users.index'))
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status_aktif' => false,
        ]);

        $this->patch("/users/{$user->id}/toggle-status")
            ->assertRedirect(route('users.index'))
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status_aktif' => true,
        ]);
    }

    public function test_superadmin_cannot_deactivate_their_own_account(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'status_aktif' => true,
        ]);

        $this->actingAs($superadmin)
            ->patch("/users/{$superadmin->id}/toggle-status")
            ->assertSessionHasErrors('status_error');

        $this->assertDatabaseHas('users', [
            'id' => $superadmin->id,
            'status_aktif' => true,
        ]);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'status_aktif' => false,
        ]);

        $this->post('/login', [
            'username' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_active_user_can_log_in(): void
    {
        $user = User::factory()->create([
            'status_aktif' => true,
        ]);

        $this->post('/login', [
            'username' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_user_with_an_existing_session_is_logged_out(): void
    {
        $user = User::factory()->create([
            'status_aktif' => false,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
