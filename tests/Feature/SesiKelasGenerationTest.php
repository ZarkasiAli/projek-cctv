<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SesiKelasGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_generates_only_matching_day_sessions_and_is_idempotent(): void
    {
        $mondaySchedule = $this->createSchedule('Senin', 1);
        $this->createSchedule('Selasa', 2);

        $this->artisan('sesi:generate', ['--date' => '2026-12-09'])
            ->assertSuccessful();

        $this->assertDatabaseCount('sesi_kelas', 0);

        $this->artisan('sesi:generate', ['--date' => '2026-12-07'])
            ->assertSuccessful();

        $session = SesiKelas::where('jadwal_id', $mondaySchedule->id)->firstOrFail();
        $this->assertSame('2026-12-07', $session->tanggal->toDateString());
        $this->assertSame('belum', $session->status_verifikasi);
        $this->assertDatabaseCount('sesi_kelas', 1);

        $this->artisan('sesi:generate', ['--date' => '2026-12-07'])
            ->assertSuccessful();

        $this->assertDatabaseCount('sesi_kelas', 1);
    }

    public function test_manual_generation_does_not_use_schedules_from_other_days(): void
    {
        $this->createSchedule('Senin', 1);

        $this->actingAs(User::factory()->create())
            ->post('/generate-sesi', [
            'tanggal' => '2026-12-09',
        ])
            ->assertRedirect(route('sesi.index', ['tanggal' => '2026-12-09']))
            ->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('sesi_kelas', 0);
    }

    private function createSchedule(string $day, int $sequence): Jadwal
    {
        $code = str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        $room = Ruangan::create([
            'nama' => "Ruang {$code}",
            'kode_ruangan' => $code,
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        $dosen = MasterDosen::create([
            'kode_dosen' => "D{$code}",
            'nip' => "NIP{$code}",
            'nama' => "Dosen {$code}",
            'status_aktif' => true,
        ]);
        $mataKuliah = MasterMataKuliah::create([
            'kode_mata_kuliah' => "MK{$code}",
            'nama_mata_kuliah' => "Mata Kuliah {$code}",
        ]);

        $attributes = [
            'ruangan_id' => $room->id,
            'dosen_id' => $dosen->id,
            'mata_kuliah_id' => $mataKuliah->id,
            'hari' => $day,
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'prodi' => 'Test',
            'kelas' => "Test {$code}",
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('jadwal', 'jam_ke')) {
            $attributes['jam_ke'] = 1;
        }

        $jadwalId = DB::table('jadwal')->insertGetId($attributes);

        return Jadwal::findOrFail($jadwalId);
    }
}
