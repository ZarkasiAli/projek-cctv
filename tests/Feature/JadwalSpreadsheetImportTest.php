<?php

namespace Tests\Feature;

use App\Exports\JadwalTemplateExport;
use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class JadwalSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_templates_can_be_downloaded_as_xlsx_and_csv(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('mata-kuliah.jadwal-template', ['format' => 'xlsx']))
            ->assertOk()
            ->assertDownload('template_jadwal_perkuliahan.xlsx');

        $this->actingAs(User::factory()->create())
            ->get(route('mata-kuliah.jadwal-template', ['format' => 'csv']))
            ->assertOk()
            ->assertDownload('template_jadwal_perkuliahan.csv');
    }

    public function test_csv_schedule_file_is_imported_and_redirects_to_the_schedule_page(): void
    {
        $this->createMasterData();

        $response = $this->from(route('mata-kuliah.index'))
            ->actingAs(User::factory()->create())
            ->post(route('mata-kuliah.import-jadwal'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.csv',
                    $this->csvWithRows([
                        ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2A'],
                    ])
                ),
            ]);

        $response->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('success', '1 jadwal berhasil diimpor.');

        $this->assertDatabaseHas('jadwal', [
            'jam_ke' => 1,
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:40:00',
        ]);
    }

    public function test_xlsx_schedule_file_is_imported(): void
    {
        $this->createMasterData();

        $export = new class implements FromArray, WithHeadings
        {
            public function array(): array
            {
                return [
                    ['MK101', 'DSN101', 'R-101', 'Selasa', 3, 4, '09:00', '10:40', 'Teknik Informatika', 'TI-2B'],
                ];
            }

            public function headings(): array
            {
                return array_values(JadwalTemplateExport::HEADINGS);
            }
        };

        $this->actingAs(User::factory()->create())
            ->post(route('mata-kuliah.import-jadwal'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.xlsx',
                    Excel::raw($export, ExcelFormat::XLSX)
                ),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('success', '1 jadwal berhasil diimpor.');

        $this->assertDatabaseHas('jadwal', [
            'hari' => 'Selasa',
            'jam_ke_mulai' => 3,
            'jam_ke_selesai' => 4,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:40:00',
        ]);
    }

    public function test_invalid_reference_cancels_the_entire_file_and_reports_the_row(): void
    {
        $this->createMasterData();
        $file = UploadedFile::fake()->createWithContent(
            'jadwal.csv',
            $this->csvWithRows([
                ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2A'],
                ['MK-TIDAK-ADA', 'DSN101', 'R-101', 'Selasa', '3', '4', '09:00', '10:40', 'Teknik Informatika', 'TI-2B'],
            ])
        );

        $this->from(route('mata-kuliah.index'))
            ->actingAs(User::factory()->create())
            ->post(route('mata-kuliah.import-jadwal'), ['jadwal_file' => $file])
            ->assertRedirect(route('mata-kuliah.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, "Baris 3: Kode Mata Kuliah 'MK-TIDAK-ADA'")
                );
            });

        $this->assertSame(0, Jadwal::count());
    }

    public function test_room_conflict_inside_the_file_cancels_all_schedules(): void
    {
        $this->createMasterData();
        $rows = [
            ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2A'],
            ['MK101', 'DSN101', 'R-101', 'Senin', '2', '3', '08:00', '09:40', 'Teknik Informatika', 'TI-2B'],
        ];

        $this->from(route('mata-kuliah.index'))
            ->actingAs(User::factory()->create())
            ->post(route('mata-kuliah.import-jadwal'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent('jadwal.csv', $this->csvWithRows($rows)),
            ])
            ->assertRedirect(route('mata-kuliah.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, 'Baris 3: jadwal bentrok')
                );
            });

        $this->assertSame(0, Jadwal::count());
    }

    public function test_conflict_with_a_saved_schedule_prevents_import(): void
    {
        $this->createMasterData();
        $room = Ruangan::where('kode_ruangan', 'R-101')->firstOrFail();
        $lecturer = MasterDosen::where('kode_dosen', 'DSN101')->firstOrFail();
        $course = MasterMataKuliah::where('kode_mata_kuliah', 'MK101')->firstOrFail();
        $existingSchedule = new Jadwal([
            'ruangan_id' => $room->id,
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'hari' => 'Senin',
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => 2,
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:30',
            'prodi' => 'Teknik Informatika',
            'kelas' => 'TI-2A',
        ]);
        $existingSchedule->setAttribute('jam_ke', 1);
        $existingSchedule->save();

        $this->from(route('mata-kuliah.index'))
            ->actingAs(User::factory()->create())
            ->post(route('mata-kuliah.import-jadwal'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.csv',
                    $this->csvWithRows([
                        ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2B'],
                    ])
                ),
            ])
            ->assertRedirect(route('mata-kuliah.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, 'Baris 2: jadwal bentrok')
                );
            });

        $this->assertSame(1, Jadwal::count());
    }

    private function createMasterData(): void
    {
        Ruangan::create([
            'nama' => 'Ruang Uji 101',
            'kode_ruangan' => 'R-101',
            'kategori' => Ruangan::KATEGORI_KULIAH,
        ]);
        MasterDosen::create([
            'kode_dosen' => 'DSN101',
            'nama' => 'Dosen Uji',
            'status_aktif' => true,
        ]);
        MasterMataKuliah::create([
            'kode_mata_kuliah' => 'MK101',
            'nama_mata_kuliah' => 'Mata Kuliah Uji',
        ]);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function csvWithRows(array $rows): string
    {
        $headings = array_values(JadwalTemplateExport::HEADINGS);
        $lines = [implode(',', $headings)];

        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return implode("\n", $lines);
    }
}
