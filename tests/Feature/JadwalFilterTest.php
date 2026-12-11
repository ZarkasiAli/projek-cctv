<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class JadwalFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_schedule_filters_form_submits_using_post(): void
    {
        $this->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('action="' . route('jadwal.filter') . '"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_post_schedule_filters_combine_search_day_and_room(): void
    {
        $firstRoom = Ruangan::create([
            'nama' => 'Ruang Uji 1',
            'kode_ruangan' => '0701',
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        $secondRoom = Ruangan::create([
            'nama' => 'Ruang Uji 2',
            'kode_ruangan' => '0702',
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

        $matchingSchedule = $this->createSchedule($firstRoom, $lecturer, $course, 'Selasa');
        $this->createSchedule($firstRoom, $lecturer, $course, 'Senin');
        $this->createSchedule($secondRoom, $lecturer, $course, 'Selasa');

        $this->post(route('jadwal.filter'), [
            'search' => 'Pemrograman',
            'hari' => 'Selasa',
            'ruangan_id' => $firstRoom->id,
        ])
            ->assertOk()
            ->assertViewHas('jadwalList', function (LengthAwarePaginator $jadwalList) use ($matchingSchedule): bool {
                return $jadwalList->total() === 1
                    && $jadwalList->getCollection()->modelKeys() === [$matchingSchedule->id];
            });
    }

    private function createSchedule(
        Ruangan $ruangan,
        MasterDosen $dosen,
        MasterMataKuliah $mataKuliah,
        string $hari
    ): Jadwal {
        $jadwal = new Jadwal([
            'ruangan_id' => $ruangan->id,
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
            'dosen_id' => $dosen->id,
            'mata_kuliah_id' => $mataKuliah->id,
            'hari' => $hari,
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:40',
            'prodi' => 'TI',
            'kelas' => 'TI-2A',
        ]);
        $jadwal->setAttribute('jam_ke', 1);
        $jadwal->save();

        return $jadwal;
    }
}
