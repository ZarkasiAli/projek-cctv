<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    private int $scheduleSequence = 0;

    public function test_admin_can_delete_selected_schedules_and_related_sessions_with_filters_preserved(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $room = $this->createRoom('101');
        $otherRoom = $this->createRoom('102');
        $firstSchedule = $this->createSchedule($room, $semester, 'TI-1A');
        $secondSchedule = $this->createSchedule($room, $semester, 'TI-1B');
        $unselectedSchedule = $this->createSchedule($otherRoom, $semester, 'TI-2A');
        $firstSession = $this->createSession($firstSchedule);
        $secondSession = $this->createSession($secondSchedule);
        $unselectedSession = $this->createSession($unselectedSchedule);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('jadwal.bulk-destroy-selected'), [
                'jadwal_ids' => [$firstSchedule->id, $secondSchedule->id],
                'search' => 'TI-1',
                'hari' => 'Senin',
                'ruangan_id' => $room->id,
                'semester_id' => $semester->id,
            ])
            ->assertRedirect(route('jadwal.index', [
                'search' => 'TI-1',
                'hari' => 'Senin',
                'ruangan_id' => $room->id,
                'semester_id' => $semester->id,
            ]))
            ->assertSessionHas('success', '2 jadwal dan sesi terkait berhasil dihapus.');

        $this->assertDatabaseMissing('jadwal', ['id' => $firstSchedule->id]);
        $this->assertDatabaseMissing('jadwal', ['id' => $secondSchedule->id]);
        $this->assertDatabaseHas('jadwal', ['id' => $unselectedSchedule->id]);
        $this->assertDatabaseMissing('sesi_kelas', ['id' => $firstSession->id]);
        $this->assertDatabaseMissing('sesi_kelas', ['id' => $secondSession->id]);
        $this->assertDatabaseHas('sesi_kelas', ['id' => $unselectedSession->id]);
    }

    public function test_admin_can_delete_all_matching_filter_results_across_pages(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $otherSemester = Semester::create([
            'nama' => 'Semester Berikutnya',
            'status' => 'nonaktif',
        ]);
        $room = $this->createRoom('201');
        $otherRoom = $this->createRoom('202');
        $matchingSchedules = collect();

        for ($index = 1; $index <= 11; $index++) {
            $matchingSchedules->push($this->createSchedule($room, $semester, "RPL-{$index}"));
        }

        $unmatchedRoomSchedule = $this->createSchedule($otherRoom, $semester, 'RPL-ROOM');
        $unmatchedSemesterSchedule = $this->createSchedule($room, $otherSemester, 'RPL-SEMESTER');
        $matchingSessions = $matchingSchedules->map(fn (Jadwal $schedule): SesiKelas => $this->createSession($schedule));
        $unmatchedRoomSession = $this->createSession($unmatchedRoomSchedule);
        $unmatchedSemesterSession = $this->createSession($unmatchedSemesterSchedule);
        $filters = [
            'search' => 'RPL-',
            'hari' => 'Senin',
            'ruangan_id' => $room->id,
            'semester_id' => $semester->id,
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('jadwal.bulk-destroy-filtered'), $filters)
            ->assertRedirect(route('jadwal.index', $filters))
            ->assertSessionHas('success', '11 jadwal dan sesi terkait berhasil dihapus.');

        foreach ($matchingSchedules as $schedule) {
            $this->assertDatabaseMissing('jadwal', ['id' => $schedule->id]);
        }
        foreach ($matchingSessions as $session) {
            $this->assertDatabaseMissing('sesi_kelas', ['id' => $session->id]);
        }
        $this->assertDatabaseHas('jadwal', ['id' => $unmatchedRoomSchedule->id]);
        $this->assertDatabaseHas('jadwal', ['id' => $unmatchedSemesterSchedule->id]);
        $this->assertDatabaseHas('sesi_kelas', ['id' => $unmatchedRoomSession->id]);
        $this->assertDatabaseHas('sesi_kelas', ['id' => $unmatchedSemesterSession->id]);
    }

    public function test_selected_delete_rejects_schedule_ids_outside_the_active_filter(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $room = $this->createRoom('301');
        $otherRoom = $this->createRoom('302');
        $matchingSchedule = $this->createSchedule($room, $semester, 'TI-3A');
        $outsideFilterSchedule = $this->createSchedule($otherRoom, $semester, 'TI-3B');

        $filters = [
            'ruangan_id' => $room->id,
            'semester_id' => $semester->id,
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->from(route('jadwal.index'))
            ->delete(route('jadwal.bulk-destroy-selected'), [
                'jadwal_ids' => [$matchingSchedule->id, $outsideFilterSchedule->id],
                ...$filters,
            ])
            ->assertRedirect(route('jadwal.index', $filters))
            ->assertSessionHasErrorsIn('bulkDelete', 'jadwal_ids');

        $this->assertDatabaseHas('jadwal', ['id' => $matchingSchedule->id]);
        $this->assertDatabaseHas('jadwal', ['id' => $outsideFilterSchedule->id]);
    }

    public function test_selected_delete_without_any_selection_returns_to_the_schedule_page(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $room = $this->createRoom('303');
        $schedule = $this->createSchedule($room, $semester, 'TI-3C');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->from(route('jadwal.filter'))
            ->delete(route('jadwal.bulk-destroy-selected'), [
                'ruangan_id' => $room->id,
                'semester_id' => $semester->id,
            ])
            ->assertRedirect(route('jadwal.index', [
                'ruangan_id' => $room->id,
                'semester_id' => $semester->id,
            ]))
            ->assertSessionHasErrorsIn('bulkDelete', 'jadwal_ids');

        $this->assertDatabaseHas('jadwal', ['id' => $schedule->id]);
    }

    public function test_management_user_cannot_bulk_delete_schedules(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $room = $this->createRoom('401');
        $schedule = $this->createSchedule($room, $semester, 'TI-4A');

        $this->actingAs(User::factory()->create(['role' => 'manajemen']))
            ->delete(route('jadwal.bulk-destroy-selected'), [
                'jadwal_ids' => [$schedule->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('jadwal', ['id' => $schedule->id]);
    }

    public function test_schedule_delete_mode_hides_selection_controls_until_requested(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $room = $this->createRoom('501');
        $schedule = $this->createSchedule($room, $semester, 'TI-5A');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('id="enterBulkDeleteMode"', false)
            ->assertSee('aria-label="Masuk ke mode hapus jadwal"', false)
            ->assertSee('<span>Hapus</span>', false)
            ->assertSee('<svg class="h-4 w-4"', false)
            ->assertSee('id="bulkDeleteToolbar" class="hidden', false)
            ->assertSee('jadwal-delete-mode-column hidden', false)
            ->assertSee('id="exitBulkDeleteMode"', false)
            ->assertSee('jadwal_ids[]', false)
            ->assertSee('Hapus Semua Hasil Filter', false)
            ->assertSee('return confirm(', false)
            ->assertSee('setBulkDeleteMode(true)', false)
            ->assertDontSee(route('jadwal.destroy', $schedule->id), false);
    }

    private function createRoom(string $code): Ruangan
    {
        return Ruangan::create([
            'nama' => "Ruang {$code}",
            'kode_ruangan' => $code,
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
    }

    private function createSchedule(Ruangan $room, Semester $semester, string $class): Jadwal
    {
        $this->scheduleSequence++;
        $code = str_pad((string) $this->scheduleSequence, 4, '0', STR_PAD_LEFT);
        $lecturer = MasterDosen::create([
            'kode_dosen' => "D{$code}",
            'nama' => "Dosen {$code}",
            'status_aktif' => true,
        ]);
        $course = MasterMataKuliah::create([
            'kode_mata_kuliah' => "MK{$code}",
            'nama_mata_kuliah' => "Mata Kuliah {$code}",
        ]);
        $schedule = new Jadwal([
            'ruangan_id' => $room->id,
            'semester_id' => $semester->id,
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'hari' => 'Senin',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:40',
            'prodi' => 'TI',
            'kelas' => $class,
        ]);
        $schedule->setAttribute('jam_ke', 1);
        $schedule->save();

        return $schedule;
    }

    private function createSession(Jadwal $schedule): SesiKelas
    {
        return SesiKelas::create([
            'jadwal_id' => $schedule->id,
            'tanggal' => '2026-12-21',
            'status_verifikasi' => 'belum',
        ]);
    }
}
