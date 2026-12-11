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
}
