<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SesiKelasGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_session_generation_is_scheduled_for_the_first_day_at_0005(): void
    {
        $scheduledEvent = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains($event->command, 'sesi:generate'));

        $this->assertInstanceOf(Event::class, $scheduledEvent);
        $this->assertSame('5 0 1 * *', $scheduledEvent->expression);
        $this->assertSame(config('app.timezone'), $scheduledEvent->timezone);
    }

    public function test_command_generates_monthly_sessions_for_matching_days_and_is_idempotent(): void
    {
        $mondaySchedule = $this->createSchedule('Senin', 1);
        $tuesdaySchedule = $this->createSchedule('Selasa', 2);

        $this->artisan('sesi:generate', ['--month' => '2026-12'])
            ->assertSuccessful();

        $mondaySession = SesiKelas::where('jadwal_id', $mondaySchedule->id)->firstOrFail();
        $tuesdaySession = SesiKelas::where('jadwal_id', $tuesdaySchedule->id)->firstOrFail();
        $this->assertSame('Senin', SesiKelas::getIndonesianDayName($mondaySession->tanggal));
        $this->assertSame('Selasa', SesiKelas::getIndonesianDayName($tuesdaySession->tanggal));
        $this->assertSame('2026-12', $mondaySession->tanggal->format('Y-m'));
        $this->assertSame('belum', $mondaySession->status_verifikasi);
        $this->assertDatabaseCount('sesi_kelas', 9);

        $this->artisan('sesi:generate', ['--month' => '2026-12'])
            ->assertSuccessful();

        $this->assertDatabaseCount('sesi_kelas', 9);
    }

    public function test_manual_generation_creates_sessions_for_the_selected_month(): void
    {
        $this->createSchedule('Senin', 1);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sesi.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Generate Sesi Bulan Ini');

        $this->actingAs($user)
            ->post('/generate-sesi', [
                'bulan' => '2026-12',
            ])
            ->assertRedirect(route('sesi.index', ['bulan' => '2026-12']))
            ->assertSessionHas('success', '4 sesi berhasil dibuat untuk Desember 2026.');

        $this->assertDatabaseCount('sesi_kelas', 4);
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
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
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
