<?php

namespace Tests\Feature;

use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\MasterVerifikasi;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SesiKelasFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_search_matches_course_lecturer_room_class_and_attendance(): void
    {
        $this->createSession(1, '2026-12-01', 'Match', 'terverifikasi', MasterVerifikasi::where('nama', 'Hadir')->firstOrFail());
        $this->createSession(2, '2026-12-02', 'Other', 'belum');
        $user = User::factory()->create();

        foreach (['Course Match', 'Lecturer Match', 'RMatch', 'Class Match', 'Hadir'] as $search) {
            $this->actingAs($user)
                ->get(route('sesi.index', [
                    'bulan' => '2026-12',
                    'search' => $search,
                ]))
                ->assertOk()
                ->assertSee('MKMatch')
                ->assertDontSee('MKOther');
        }
    }

    public function test_session_status_filter_only_shows_matching_verification_status(): void
    {
        $this->createSession(1, '2026-12-01', 'Verified', 'terverifikasi', MasterVerifikasi::where('nama', 'Hadir')->firstOrFail());
        $this->createSession(2, '2026-12-02', 'Unverified', 'belum');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sesi.index', [
                'bulan' => '2026-12',
                'status_verifikasi' => 'terverifikasi',
            ]))
            ->assertOk()
            ->assertSee('MKVerified')
            ->assertDontSee('MKUnverified');

        $this->get(route('sesi.index', [
            'bulan' => '2026-12',
            'status_verifikasi' => 'belum',
        ]))
            ->assertOk()
            ->assertSee('MKUnverified')
            ->assertDontSee('MKVerified');
    }

    public function test_month_filter_is_preserved_and_excludes_sessions_from_other_months(): void
    {
        $this->createSession(1, '2026-12-01', 'December', 'belum');
        $this->createSession(2, '2027-01-01', 'January', 'belum');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sesi.index', [
                'bulan' => '2026-12',
                'search' => '',
                'status_verifikasi' => 'all',
            ]))
            ->assertOk()
            ->assertSee('MKDecember')
            ->assertDontSee('MKJanuary')
            ->assertSee('name="bulan" value="2026-12"', false);
    }

    public function test_date_filter_only_shows_sessions_from_the_selected_date(): void
    {
        $this->createSession(1, '2026-12-01', 'FirstDate', 'belum');
        $this->createSession(2, '2026-12-02', 'SelectedDate', 'belum');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sesi.index', [
                'bulan' => '2026-12',
                'tanggal' => '2026-12-02',
            ]))
            ->assertOk()
            ->assertSee('MKSelectedDate')
            ->assertDontSee('MKFirstDate')
            ->assertSee('value="2026-12-02"', false);
    }

    public function test_invalid_verification_status_filter_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('sesi.index', ['bulan' => '2026-12']))
            ->get(route('sesi.index', [
                'bulan' => '2026-12',
                'status_verifikasi' => 'invalid',
            ]))
            ->assertRedirect(route('sesi.index', ['bulan' => '2026-12']))
            ->assertSessionHasErrors('status_verifikasi');
    }

    public function test_invalid_date_filter_format_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('sesi.index', ['bulan' => '2026-12']))
            ->get(route('sesi.index', [
                'bulan' => '2026-12',
                'tanggal' => '2026-12',
            ]))
            ->assertRedirect(route('sesi.index', ['bulan' => '2026-12']))
            ->assertSessionHasErrors('tanggal');
    }

    private function createSession(
        int $sequence,
        string $date,
        string $marker,
        string $verificationStatus,
        ?MasterVerifikasi $attendanceStatus = null,
    ): SesiKelas {
        $code = str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        $room = Ruangan::create([
            'nama' => "Room {$marker}",
            'kode_ruangan' => "R{$marker}",
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        $lecturer = MasterDosen::create([
            'kode_dosen' => "D{$code}",
            'nip' => "NIP{$code}",
            'nama' => "Lecturer {$marker}",
            'status_aktif' => true,
        ]);
        $course = MasterMataKuliah::create([
            'kode_mata_kuliah' => "MK{$marker}",
            'nama_mata_kuliah' => "Course {$marker}",
        ]);
        $scheduleAttributes = [
            'ruangan_id' => $room->id,
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'hari' => 'Senin',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'prodi' => "Program {$marker}",
            'kelas' => "Class {$marker}",
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('jadwal', 'jam_ke')) {
            $scheduleAttributes['jam_ke'] = 1;
        }

        $scheduleId = DB::table('jadwal')->insertGetId($scheduleAttributes);

        return SesiKelas::create([
            'jadwal_id' => $scheduleId,
            'tanggal' => $date,
            'status_verifikasi' => $verificationStatus,
            'master_verifikasi_id' => $attendanceStatus?->id,
        ]);
    }
}
