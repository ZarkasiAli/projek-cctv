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

class CctvMonitoringPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_cctv_page_keeps_unavailable_rooms_and_shows_unavailable_message(): void
    {
        Ruangan::create([
            'nama' => 'Lab RPL 1',
            'kode_ruangan' => 'RPL-1',
            'lokasi' => 'Gedung A',
            'link_stream_cctv' => 'https://example.com/live/stream.m3u8',
        ]);

        Ruangan::create([
            'nama' => 'Lab Lama',
            'kode_ruangan' => 'OLD-1',
            'lokasi' => 'Gedung A',
            'link_stream_cctv' => 'http://localhost/cctv/lab-lama',
        ]);

        $response = $this->get('/cctv?ruangan_id=2');

        $response->assertStatus(200);
        $response->assertSee('https://cdn.jsdelivr.net/npm/hls.js', false);
        $response->assertSee('Tidak tersedia', false);
        $response->assertDontSee('images/cctv_feed.jpg', false);
        $response->assertSee('OLD-1', false);
        $response->assertSee('Lab Lama', false);
    }

    public function test_cctv_room_selector_has_pagination_controls(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Ruangan::create([
                'nama' => "Ruangan {$i}",
                'kode_ruangan' => "R{$i}",
                'lokasi' => 'Gedung A',
                'link_stream_cctv' => 'https://example.com/live/stream-' . $i . '.m3u8',
            ]);
        }

        $response = $this->get('/cctv?ruangan_id=1');

        $response->assertStatus(200);
        $response->assertSee('room-page-prev', false);
        $response->assertSee('room-page-next', false);
    }

    public function test_cctv_filter_offers_a_mobile_floor_dropdown_before_the_room_selector(): void
    {
        Ruangan::create([
            'nama' => 'Ruang Lantai 5',
            'kode_ruangan' => 'L5-1',
            'lokasi' => 'Lantai 5',
            'link_stream_cctv' => 'https://example.com/live/floor-5.m3u8',
        ]);

        $response = $this->get('/cctv?kategori=kuliah');

        $response->assertOk();
        $response->assertSee('id="cctvFloorSelect"', false);
        $response->assertSee('Semua Lantai', false);
        $response->assertSee('Lantai 5');
        $response->assertSee('id="cctvRoomSelect"', false);
    }

    public function test_cctv_grid_shows_all_playable_streams_and_marks_unavailable_ones(): void
    {
        Ruangan::create([
            'nama' => 'Lab Livestream',
            'kode_ruangan' => 'LIV-1',
            'lokasi' => 'Gedung A',
            'link_stream_cctv' => 'https://example.com/live/lab.m3u8',
        ]);

        Ruangan::create([
            'nama' => 'Lab Offline',
            'kode_ruangan' => 'OFF-1',
            'lokasi' => 'Gedung B',
            'link_stream_cctv' => null,
        ]);

        $response = $this->get('/cctv?mode=grid');

        $response->assertStatus(200);
        $response->assertSee('cctv-grid-video', false);
        $response->assertSee('Tidak tersedia', false);
    }

    public function test_cctv_does_not_show_class_until_today_session_has_been_generated(): void
    {
        $room = Ruangan::create([
            'nama' => 'Ruang Belum Digenerate',
            'kode_ruangan' => 'GEN-1',
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        $lecturer = MasterDosen::create([
            'kode_dosen' => 'GEN-D',
            'nama' => 'Dosen Generate',
            'status_aktif' => true,
        ]);
        $course = MasterMataKuliah::create([
            'kode_mata_kuliah' => 'GEN-MK',
            'nama_mata_kuliah' => 'Kelas Belum Digenerate',
        ]);
        $schedule = new Jadwal([
            'ruangan_id' => $room->id,
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'hari' => SesiKelas::getIndonesianDayName(now()),
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 12,
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'prodi' => 'Test',
            'kelas' => 'Test',
        ]);
        $schedule->setAttribute('jam_ke', 1);
        $schedule->save();

        $this->get(route('cctv.index', ['ruangan_id' => $room->id]))
            ->assertOk()
            ->assertDontSee('Kelas Belum Digenerate')
            ->assertSee('Sesi kuliah hari ini belum dibuat.')
            ->assertSee(route('sesi.index', ['bulan' => now()->format('Y-m')]), false);
    }
}
