<?php

namespace Tests\Feature;

use App\Models\MasterVerifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterVerifikasiControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_verification_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->post(route('master-verifikasi.store'), [
                'nama' => 'Terlambat',
                'status' => 'aktif',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'))
            ->assertSessionHas('success', 'Status verifikasi berhasil ditambahkan.');
        $this->assertDatabaseHas('master_verifikasi', [
            'nama' => 'Terlambat',
            'status' => 'aktif',
        ]);
    }

    public function test_admin_can_edit_a_verification_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $verificationStatus = MasterVerifikasi::create([
            'nama' => 'Terlambat',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->put(route('master-verifikasi.update', $verificationStatus), [
                'nama' => 'Izin',
                'status' => 'nonaktif',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'))
            ->assertSessionHas('success', 'Status verifikasi berhasil diperbarui.');
        $this->assertDatabaseHas('master_verifikasi', [
            'id' => $verificationStatus->id,
            'nama' => 'Izin',
            'status' => 'nonaktif',
        ]);
    }

    public function test_admin_can_keep_the_current_name_when_editing_a_verification_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $verificationStatus = MasterVerifikasi::create([
            'nama' => 'Terlambat',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->put(route('master-verifikasi.update', $verificationStatus), [
                'nama' => 'Terlambat',
                'status' => 'nonaktif',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'));
        $this->assertDatabaseHas('master_verifikasi', [
            'id' => $verificationStatus->id,
            'nama' => 'Terlambat',
            'status' => 'nonaktif',
        ]);
    }

    public function test_management_user_cannot_create_or_edit_a_verification_status(): void
    {
        $managementUser = User::factory()->create(['role' => 'manajemen']);
        $verificationStatus = MasterVerifikasi::create([
            'nama' => 'Terlambat',
            'status' => 'aktif',
        ]);

        $this->actingAs($managementUser)
            ->post(route('master-verifikasi.store'), [
                'nama' => 'Izin',
                'status' => 'aktif',
            ])
            ->assertForbidden();

        $this->put(route('master-verifikasi.update', $verificationStatus), [
            'nama' => 'Izin',
            'status' => 'nonaktif',
        ])->assertForbidden();

        $this->assertDatabaseHas('master_verifikasi', [
            'id' => $verificationStatus->id,
            'nama' => 'Terlambat',
            'status' => 'aktif',
        ]);
        $this->assertDatabaseMissing('master_verifikasi', [
            'nama' => 'Izin',
        ]);
    }

    public function test_guest_is_redirected_from_creating_or_editing_a_verification_status(): void
    {
        $verificationStatus = MasterVerifikasi::create([
            'nama' => 'Terlambat',
            'status' => 'aktif',
        ]);

        $this->post(route('master-verifikasi.store'), [
            'nama' => 'Izin',
            'status' => 'aktif',
        ])->assertRedirect(route('login'));

        $this->put(route('master-verifikasi.update', $verificationStatus), [
            'nama' => 'Izin',
            'status' => 'nonaktif',
        ])->assertRedirect(route('login'));
    }

    public function test_duplicate_verification_status_names_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MasterVerifikasi::create([
            'nama' => 'Izin',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('master-verifikasi.index'))
            ->post(route('master-verifikasi.store'), [
                'nama' => 'Izin',
                'status' => 'aktif',
                '_form' => 'create',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'))
            ->assertSessionHasErrors('nama');
        $this->assertDatabaseCount('master_verifikasi', 3);
    }

    public function test_invalid_verification_status_values_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->from(route('master-verifikasi.index'))
            ->post(route('master-verifikasi.store'), [
                'nama' => 'Terlambat',
                'status' => 'unknown',
                '_form' => 'create',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseMissing('master_verifikasi', [
            'nama' => 'Terlambat',
        ]);
    }

    public function test_required_verification_status_fields_are_rejected_when_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->from(route('master-verifikasi.index'))
            ->post(route('master-verifikasi.store'), [
                '_form' => 'create',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'))
            ->assertSessionHasErrors(['nama', 'status']);
        $this->assertDatabaseCount('master_verifikasi', 2);
    }

    public function test_verification_status_names_longer_than_50_characters_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->from(route('master-verifikasi.index'))
            ->post(route('master-verifikasi.store'), [
                'nama' => str_repeat('a', 51),
                'status' => 'aktif',
                '_form' => 'create',
            ]);

        $response->assertRedirect(route('master-verifikasi.index'))
            ->assertSessionHasErrors('nama');
        $this->assertDatabaseCount('master_verifikasi', 2);
    }

    public function test_admin_sees_controls_for_adding_and_editing_verification_statuses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('master-verifikasi.index'))
            ->assertOk()
            ->assertSee('Tambah Status')
            ->assertSee('Edit');
    }
}
