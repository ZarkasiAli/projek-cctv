<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MataKuliahSchedulePopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_count_button_contains_the_course_schedules_for_its_popup(): void
    {
        $room = Ruangan::create([
            'nama' => 'Ruang Uji 1',
            'kode_ruangan' => '0701',
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        $lecturer = MasterDosen::create([
            'kode_dosen' => 'DSN-UJI',
            'nama' => 'Dosen Uji',
            'status_aktif' => true,
        ]);
        $course = MasterMataKuliah::create([
            'kode_mata_kuliah' => 'MK-UJI',
            'nama_mata_kuliah' => 'Pemrograman Uji',
        ]);

        $schedule = new Jadwal([
            'ruangan_id' => $room->id,
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'hari' => 'Selasa',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:40',
            'prodi' => 'TI',
            'kelas' => 'TI-2A',
        ]);
        $schedule->setAttribute('jam_ke', 1);
        $schedule->save();

        $this->actingAs(User::factory()->create())
            ->get(route('mata-kuliah.index'))
            ->assertOk()
            ->assertSee('data-schedule-modal-trigger', false)
            ->assertSee('data-course-name="Pemrograman Uji"', false)
            ->assertSee('Selasa', false)
            ->assertSee('07:00 - 08:40', false)
            ->assertSee('Ruang Uji 1', false)
            ->assertSee('Dosen Uji', false)
            ->assertSee('TI - TI-2A', false)
            ->assertSee('Template Jadwal Perkuliahan')
            ->assertSee('Unduh Template Excel')
            ->assertSee(route('mata-kuliah.jadwal-template', ['format' => 'xlsx']), false)
            ->assertDontSee('Unduh Template CSV')
            ->assertSee('Upload Jadwal');
    }
}
