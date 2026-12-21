<?php

namespace Tests\Feature;

use App\Exports\JadwalTemplateExport;
use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class JadwalSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_template_can_be_downloaded_as_xlsx_only(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('jadwal.template', ['format' => 'xlsx']))
            ->assertOk()
            ->assertDownload('template_jadwal_perkuliahan.xlsx');

        $this->get('/jadwal/template/csv')->assertNotFound();
    }

    public function test_schedule_page_contains_template_download_and_import_controls(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Template Jadwal Perkuliahan')
            ->assertSee(route('jadwal.template', ['format' => 'xlsx']), false)
            ->assertSee(route('jadwal.import'), false)
            ->assertSee('Unduh Template Excel')
            ->assertSee('Impor Jadwal');
    }

    public function test_management_user_can_download_template_but_cannot_import_schedules(): void
    {
        $managementUser = User::factory()->create(['role' => 'manajemen']);

        $this->actingAs($managementUser)
            ->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Unduh Template Excel')
            ->assertDontSee('Impor Jadwal');

        $this->actingAs($managementUser)
            ->post(route('jadwal.import'), [])
            ->assertForbidden();
    }

    public function test_schedule_import_errors_are_displayed_on_the_schedule_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession([
                'import_errors' => ['Baris 5: jadwal bentrok.'],
            ])
            ->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Jadwal belum diimpor')
            ->assertSee('Baris 5: jadwal bentrok.');
    }

    public function test_schedule_template_shows_and_prefills_the_active_semester_id(): void
    {
        $semester = Semester::where('status', 'aktif')->firstOrFail();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'jadwal-template-');

        try {
            file_put_contents(
                $temporaryFile,
                Excel::raw(new JadwalTemplateExport($semester), ExcelFormat::XLSX)
            );
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet();

            $this->assertSame('Semester Aktif', $sheet->getCell('A1')->getValue());
            $this->assertEquals($semester->id, $sheet->getCell('B1')->getValue());
            $this->assertSame($semester->nama, $sheet->getCell('C1')->getValue());
            $this->assertSame('ID Semester', $sheet->getCell('A4')->getValue());
            $this->assertEquals($semester->id, $sheet->getCell('A5')->getValue());
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_xlsx_schedule_file_is_imported_and_redirects_to_the_schedule_page(): void
    {
        $this->createMasterData();

        $response = $this->from(route('jadwal.index'))
            ->actingAs(User::factory()->create())
            ->post(route('jadwal.import'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.xlsx',
                    $this->xlsxWithRows([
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

    public function test_csv_schedule_file_is_rejected(): void
    {
        $this->createMasterData();

        $this->from(route('jadwal.index'))
            ->actingAs(User::factory()->create())
            ->post(route('jadwal.import'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.csv',
                    $this->csvWithRows([
                        ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2A'],
                    ])
                ),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHasErrors('jadwal_file');

        $this->assertSame(0, Jadwal::count());
    }

    public function test_invalid_reference_cancels_the_entire_file_and_reports_the_row(): void
    {
        $this->createMasterData();
        $file = UploadedFile::fake()->createWithContent(
            'jadwal.xlsx',
            $this->xlsxWithRows([
                ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2A'],
                ['MK-TIDAK-ADA', 'DSN101', 'R-101', 'Selasa', '3', '4', '09:00', '10:40', 'Teknik Informatika', 'TI-2B'],
            ])
        );

        $this->from(route('jadwal.index'))
            ->actingAs(User::factory()->create())
            ->post(route('jadwal.import'), ['jadwal_file' => $file])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, "Baris 6: Kode Mata Kuliah 'MK-TIDAK-ADA'")
                );
            });

        $this->assertSame(0, Jadwal::count());
    }

    public function test_rows_for_a_different_semester_are_rejected_atomically(): void
    {
        $this->createMasterData();
        $this->from(route('jadwal.index'))
            ->actingAs(User::factory()->create())
            ->post(route('jadwal.import'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.xlsx',
                    $this->xlsxWithRows([
                        ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2A'],
                    ], 999)
                ),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, 'Baris 5: ID Semester harus sesuai semester aktif')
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

        $this->from(route('jadwal.index'))
            ->actingAs(User::factory()->create())
            ->post(route('jadwal.import'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent('jadwal.xlsx', $this->xlsxWithRows($rows)),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, 'Baris 6: jadwal bentrok')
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
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
            'dosen_id' => $lecturer->id,
            'mata_kuliah_id' => $course->id,
            'semester_id' => Semester::where('status', 'aktif')->value('id'),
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

        $this->from(route('jadwal.index'))
            ->actingAs(User::factory()->create())
            ->post(route('jadwal.import'), [
                'jadwal_file' => UploadedFile::fake()->createWithContent(
                    'jadwal.xlsx',
                    $this->xlsxWithRows([
                        ['MK101', 'DSN101', 'R-101', 'Senin', '1', '2', '07:00', '08:40', 'Teknik Informatika', 'TI-2B'],
                    ])
                ),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                return collect($errors)->contains(
                    static fn (string $error): bool => str_contains($error, 'Baris 5: jadwal bentrok')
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

    /**
     * @param  list<list<string>>  $rows
     */
    private function xlsxWithRows(array $rows, ?int $semesterId = null): string
    {
        $semesterId ??= (int) Semester::where('status', 'aktif')->value('id');
        $rows = array_map(
            static fn (array $row): array => [$semesterId, ...$row],
            $rows
        );

        $export = new class($rows) implements FromArray, WithCustomStartCell, WithHeadings
        {
            /**
             * @param  list<list<string>>  $rows
             */
            public function __construct(private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return array_values(JadwalTemplateExport::HEADINGS);
            }

            public function startCell(): string
            {
                return 'A4';
            }
        };

        return Excel::raw($export, ExcelFormat::XLSX);
    }
}
