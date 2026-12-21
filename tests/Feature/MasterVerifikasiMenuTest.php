<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterVerifikasiMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_verifikasi_page_requires_authentication(): void
    {
        $this->get(route('master-verifikasi.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_open_master_verifikasi_from_sidebar(): void
    {
        $managementUser = User::factory()->create(['role' => 'manajemen']);

        $this->actingAs($managementUser)
            ->get(route('master-verifikasi.index'))
            ->assertOk()
            ->assertSee('href="'.route('master-verifikasi.index').'"', false)
            ->assertSee('Master Verifikasi')
            ->assertSee('Pilihan status kehadiran')
            ->assertSee('Hadir')
            ->assertSee('Alpha')
            ->assertDontSee('Tambah Status')
            ->assertDontSee('Edit');
    }
}
