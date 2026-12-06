<?php

namespace Tests\Feature;

use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuanganKategoriSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_only_counts_lecture_rooms(): void
    {
        Ruangan::create([
            'nama' => 'Ruang Teori 1',
            'kode_ruangan' => '0501',
            'kategori' => Ruangan::KATEGORI_KULIAH,
            'lokasi' => 'Lantai 5',
            'link_stream_cctv' => 'https://example.com/live/0501.m3u8',
        ]);

        Ruangan::create([
            'nama' => 'Lobby 5',
            'kode_ruangan' => '0500',
            'kategori' => Ruangan::KATEGORI_NON_KULIAH,
            'lokasi' => 'Lantai 5',
            'link_stream_cctv' => 'https://example.com/live/0500.m3u8',
        ]);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dari 1 Total Ruang');

        $apiResponse = $this->get('/api/dashboard-status');
        $apiResponse->assertStatus(200);
        $apiResponse->assertJson([
            'total_ruangan' => 1,
            'ruangan_kosong' => 1,
            'kelas_aktif' => 0,
        ]);
    }

    public function test_ruangan_and_cctv_separate_kuliah_and_non_kuliah_tabs(): void
    {
        Ruangan::create([
            'nama' => 'Ruang Teori 1',
            'kode_ruangan' => '0501',
            'kategori' => Ruangan::KATEGORI_KULIAH,
            'lokasi' => 'Lantai 5',
            'link_stream_cctv' => 'https://example.com/live/0501.m3u8',
        ]);

        Ruangan::create([
            'nama' => 'Kantin',
            'kode_ruangan' => '0812',
            'kategori' => Ruangan::KATEGORI_NON_KULIAH,
            'lokasi' => 'Lantai 8',
            'link_stream_cctv' => 'https://example.com/live/0812.m3u8',
        ]);

        $ruanganKuliah = $this->get('/ruangan');
        $ruanganKuliah->assertStatus(200);
        $ruanganKuliah->assertSee('Ruang Teori 1');
        $ruanganKuliah->assertDontSee('Kantin');

        $ruanganNonKuliah = $this->get('/ruangan?kategori=non_kuliah');
        $ruanganNonKuliah->assertStatus(200);
        $ruanganNonKuliah->assertSee('Kantin');
        $ruanganNonKuliah->assertDontSee('Ruang Teori 1');

        $cctvKuliah = $this->get('/cctv');
        $cctvKuliah->assertStatus(200);
        $cctvKuliah->assertSee('Ruang Teori 1');
        $cctvKuliah->assertDontSee('Kantin');

        $cctvNonKuliah = $this->get('/cctv?kategori=non_kuliah');
        $cctvNonKuliah->assertStatus(200);
        $cctvNonKuliah->assertSee('Kantin');
        $cctvNonKuliah->assertDontSee('Ruang Teori 1');
    }

    public function test_jadwal_cannot_assign_non_kuliah_room(): void
    {
        $nonKuliah = Ruangan::create([
            'nama' => 'Lobby 5',
            'kode_ruangan' => '0500',
            'kategori' => Ruangan::KATEGORI_NON_KULIAH,
            'lokasi' => 'Lantai 5',
            'link_stream_cctv' => 'https://example.com/live/0500.m3u8',
        ]);

        $dosen = MasterDosen::create([
            'kode_dosen' => 'DSN1',
            'nama' => 'Dosen Uji',
            'status_aktif' => true,
        ]);

        $mk = MasterMataKuliah::create([
            'kode_mata_kuliah' => 'MK01',
            'nama_mata_kuliah' => 'Pemrograman Web',
        ]);

        $response = $this->post('/jadwal', [
            'ruangan_id' => $nonKuliah->id,
            'dosen_id' => $dosen->id,
            'mata_kuliah_id' => $mk->id,
            'hari' => 'Senin',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:40',
            'prodi' => 'TI',
            'kelas' => 'TI-2A',
        ]);

        $response->assertSessionHasErrors('ruangan_id');
    }
}
