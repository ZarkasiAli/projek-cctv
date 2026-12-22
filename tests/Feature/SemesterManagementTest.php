<?php

namespace Tests\Feature;

use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemesterManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_semester_requires_deactivating_the_current_semester_first(): void
    {
        $user = User::factory()->create();
        $activeSemester = Semester::where('status', 'aktif')->firstOrFail();

        $this->actingAs($user)
            ->post(route('semester.store'), ['nama' => '2026/2027 Genap'])
            ->assertRedirect()
            ->assertSessionHas('active_semester_warning');

        $this->get(route('semester.index'))
            ->assertOk()
            ->assertSee('Semester 2026/2027 Ganjil masih aktif.')
            ->assertSee(route('semester.deactivate', $activeSemester), false);

        $this->assertDatabaseCount('semesters', 1);

        $this->patch(route('semester.deactivate', $activeSemester))
            ->assertRedirect(route('semester.index'));

        $this->post(route('semester.store'), ['nama' => '2026/2027 Genap'])
            ->assertRedirect(route('semester.index'));

        $this->assertDatabaseHas('semesters', [
            'id' => $activeSemester->id,
            'nama' => '2026/2027 Ganjil',
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('semesters', [
            'nama' => '2026/2027 Genap',
            'status' => 'aktif',
        ]);
        $this->assertSame(1, Semester::where('status', 'aktif')->count());
    }

    public function test_another_semester_cannot_be_activated_while_one_is_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeSemester = Semester::where('status', 'aktif')->firstOrFail();
        $inactiveSemester = Semester::create([
            'nama' => '2026/2027 Genap',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->patch(route('semester.activate', $inactiveSemester))
            ->assertRedirect()
            ->assertSessionHas('active_semester_warning');

        $this->assertDatabaseHas('semesters', [
            'id' => $activeSemester->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('semesters', [
            'id' => $inactiveSemester->id,
            'status' => 'nonaktif',
        ]);
        $this->assertSame(1, Semester::where('status', 'aktif')->count());

        $this->get(route('semester.index'))
            ->assertOk()
            ->assertSee('Satu semester aktif pada satu waktu')
            ->assertSee('id="activate-semester-'.$inactiveSemester->id.'"', false)
            ->assertSee('title="Nonaktifkan semester aktif terlebih dahulu"', false);
    }

    public function test_another_semester_can_be_activated_after_deactivating_the_current_semester(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeSemester = Semester::where('status', 'aktif')->firstOrFail();
        $nextSemester = Semester::create([
            'nama' => '2026/2027 Genap',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->patch(route('semester.deactivate', $activeSemester))
            ->assertRedirect(route('semester.index'));

        $this->patch(route('semester.activate', $nextSemester))
            ->assertRedirect(route('semester.index'))
            ->assertSessionHas('success', "Semester {$nextSemester->nama} berhasil diaktifkan.");

        $this->assertDatabaseHas('semesters', [
            'id' => $activeSemester->id,
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('semesters', [
            'id' => $nextSemester->id,
            'status' => 'aktif',
        ]);
        $this->assertSame(1, Semester::where('status', 'aktif')->count());
    }
}
