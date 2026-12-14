<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\MasterVerifikasi;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CctvVerificationNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_note_is_persisted_with_the_session(): void
    {
        $user = User::factory()->create();
        $room = Ruangan::create([
            'nama' => 'Ruang Verifikasi',
            'kode_ruangan' => 'VER-1',
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        $lecturer = MasterDosen::create([
            'kode_dosen' => 'DSN-VER',
            'nip' => 'NIP-VER',
            'nama' => 'Dosen Verifikasi',
            'status_aktif' => true,
        ]);
        $course = MasterMataKuliah::create([
            'kode_mata_kuliah' => 'MK-VER',
            'nama_mata_kuliah' => 'Mata Kuliah Verifikasi',
        ]);
        $schedule = new Jadwal([
            'ruangan_id' => $room->id,
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'hari' => SesiKelas::getIndonesianDayName(now()),
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '00:00:00',
            'jam_selesai' => '23:59:59',
            'prodi' => 'Teknik Informatika',
            'kelas' => 'TI-2A',
        ]);
        $schedule->setAttribute('jam_ke', 1);
        $schedule->save();
        $session = SesiKelas::create([
            'jadwal_id' => $schedule->id,
            'tanggal' => now()->toDateString(),
            'status_verifikasi' => 'belum',
        ]);
        $attendance = MasterVerifikasi::where('nama', 'Hadir')->firstOrFail();
        $otherUser = User::factory()->create([
            'role' => 'superadmin',
        ]);
        $note = 'Kelas berlangsung tertib dan sesuai jadwal.';

        $this->actingAs($user)
            ->get(route('cctv.index', ['ruangan_id' => $room->id]))
            ->assertOk()
            ->assertSee('Status Kehadiran')
            ->assertSee('Hadir')
            ->assertSee('Alpha')
            ->assertSee($user->nama.' ('.$user->role.')')
            ->assertDontSee('name="user_id"', false);

        $this->actingAs($user)
            ->post(route('cctv.verifikasi'), [
                'sesi_id' => $session->id,
                'jadwal_id' => $schedule->id,
                'user_id' => $otherUser->id,
                'catatan' => $note,
                'master_verifikasi_id' => $attendance->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('verified_success.catatan', $note);

        $this->assertDatabaseHas('sesi_kelas', [
            'jadwal_id' => $schedule->id,
            'status_verifikasi' => 'terverifikasi',
            'catatan' => $note,
            'master_verifikasi_id' => $attendance->id,
            'diverifikasi_oleh' => $user->id,
        ]);

        $this->assertTrue(
            SesiKelas::where('jadwal_id', $schedule->id)
                ->whereDate('tanggal', now()->toDateString())
                ->exists()
        );
    }
}
