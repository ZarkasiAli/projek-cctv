<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRouteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_users_cannot_access_administrative_mutations(): void
    {
        $managementUser = User::factory()->create([
            'role' => 'manajemen',
        ]);

        $this->actingAs($managementUser)
            ->post(route('ruangan.store'))
            ->assertForbidden();

        $this->post(route('sesi.generate'), [
            'bulan' => now()->format('Y-m'),
        ])->assertForbidden();
    }

    public function test_admin_can_reach_the_monthly_session_generator(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('sesi.generate'))
            ->assertSessionHasErrors('bulan');
    }
}
