<?php

namespace App\Http\Controllers;

use App\Exports\JadwalTemplateExport;
use App\Imports\JadwalSpreadsheetImport;
use App\Models\Jadwal;
use App\Models\MasterDosen;
use App\Models\MasterMataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiKelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Exceptions\NoTypeDetectedException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $ruangan = Ruangan::kuliah()->orderBy('nama', 'asc')->get();
        $dosenList = MasterDosen::where('status_aktif', 1)->orderBy('nama', 'asc')->get();
        $mataKuliahList = MasterMataKuliah::orderBy('nama_mata_kuliah', 'asc')->get();
        $semesterList = Semester::orderByDesc('id')->get();
        $activeSemester = $semesterList->firstWhere('status', 'aktif');
        $selectedSemesterId = $request->input('semester_id', $activeSemester?->id ?? 'all');

        $query = $this->filteredScheduleQuery($request, (string) $selectedSemesterId)
            ->with(['ruangan', 'dosen', 'mataKuliah']);

        $totalJadwal = (clone $query)->count();

        $jadwalList = $query->orderByRaw(
            "CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 0 END"
        )
            ->orderBy('jam_ke_mulai', 'asc')
            ->orderBy('jam_mulai', 'asc')
            ->paginate(10)
            ->appends($request->only(['search', 'hari', 'ruangan_id', 'semester_id']))
            ->withPath(route('jadwal.index'));

        return view('jadwal.index', compact(
            'ruangan',
            'dosenList',
            'mataKuliahList',
            'semesterList',
            'activeSemester',
            'selectedSemesterId',
            'jadwalList',
            'totalJadwal'
        ));
    }

    public function downloadTemplate(string $format): BinaryFileResponse
    {
        $writerType = match ($format) {
            'xlsx' => ExcelFormat::XLSX,
            default => abort(404),
        };

        $activeSemester = Semester::where('status', 'aktif')->firstOrFail();

        return Excel::download(
            new JadwalTemplateExport($activeSemester),
            "template_jadwal_perkuliahan.{$format}",
            $writerType
        );
    }

    public function importSpreadsheet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jadwal_file' => ['required', 'file', 'max:10240', 'mimes:xlsx', 'extensions:xlsx'],
        ], [
            'jadwal_file.mimes' => 'File harus berupa template Excel (.xlsx).',
            'jadwal_file.extensions' => 'File harus menggunakan ekstensi .xlsx.',
            'jadwal_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $activeSemester = Semester::where('status', 'aktif')->first();

        if (! $activeSemester) {
            return back()->withErrors([
                'jadwal_file' => 'Belum ada semester aktif. Aktifkan semester terlebih dahulu di Master Semester.',
            ]);
        }

        $import = new JadwalSpreadsheetImport;

        try {
            Excel::import($import, $validated['jadwal_file']);
        } catch (NoTypeDetectedException|PhpSpreadsheetException $exception) {
            Log::warning('Jadwal spreadsheet could not be read.', [
                'filename' => $validated['jadwal_file']->getClientOriginalName(),
                'exception' => $exception,
            ]);

            return back()->with('import_errors', [
                'File tidak dapat dibaca. Pastikan file menggunakan template Excel (.xlsx) yang benar.',
            ]);
        }

        if ($import->rows->isEmpty()) {
            return back()->with('import_errors', [
                'File belum berisi data jadwal untuk diimpor.',
            ]);
        }

        $requiredHeaders = array_keys(JadwalTemplateExport::HEADINGS);
        $actualHeaders = $import->rows->first()->keys()->all();
        $missingHeaders = array_diff($requiredHeaders, $actualHeaders);

        if ($missingHeaders !== []) {
            $missingLabels = array_map(
                static fn (string $header): string => JadwalTemplateExport::HEADINGS[$header],
                $missingHeaders
            );

            return back()->with('import_errors', [
                'Kolom wajib tidak ditemukan: '.implode(', ', $missingLabels).'. Unduh template terbaru sebelum mengimpor.',
            ]);
        }

        $parsedRows = [];

        foreach ($import->rows as $index => $row) {
            $values = array_map(
                static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
                $row->toArray()
            );

            $scheduleValues = collect($values)->except('id_semester');
            if ($scheduleValues->every(static fn (mixed $value): bool => blank($value))) {
                continue;
            }

            $parsedRows[] = [
                'row_number' => (int) $index + 5,
                'values' => $values,
            ];
        }

        if ($parsedRows === []) {
            return back()->with('import_errors', [
                'File belum berisi data jadwal untuk diimpor.',
            ]);
        }

        $courseByCode = MasterMataKuliah::query()
            ->get(['id', 'kode_mata_kuliah'])
            ->keyBy(static fn (MasterMataKuliah $course): string => strtoupper(trim((string) $course->kode_mata_kuliah)));
        $lecturerByCode = MasterDosen::aktif()
            ->get(['id', 'kode_dosen'])
            ->keyBy(static fn (MasterDosen $lecturer): string => strtoupper(trim((string) $lecturer->kode_dosen)));
        $roomByCode = Ruangan::kuliah()
            ->get(['id', 'kode_ruangan'])
            ->keyBy(static fn (Ruangan $room): string => strtoupper(trim((string) $room->kode_ruangan)));

        $errors = [];
        $schedules = [];
        $validDays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        foreach ($parsedRows as $parsedRow) {
            $rowNumber = $parsedRow['row_number'];
            $values = $parsedRow['values'];
            $rowErrors = [];
            $courseCode = $this->spreadsheetCellToString($values['kode_mata_kuliah'] ?? null);
            $lecturerCode = $this->spreadsheetCellToString($values['kode_dosen'] ?? null);
            $roomCode = $this->spreadsheetCellToString($values['kode_ruangan'] ?? null);
            $dayInput = $this->spreadsheetCellToString($values['hari'] ?? null);
            $program = $this->spreadsheetCellToString($values['program_studi'] ?? null);
            $class = $this->spreadsheetCellToString($values['kelas'] ?? null);
            $semesterId = $this->normalizePeriod($values['id_semester'] ?? null);

            foreach ([
                'Kode Mata Kuliah' => $courseCode,
                'Kode Dosen' => $lecturerCode,
                'Kode Ruangan' => $roomCode,
                'Hari' => $dayInput,
                'Program Studi' => $program,
                'Kelas' => $class,
            ] as $label => $value) {
                if ($value === '') {
                    $rowErrors[] = "{$label} wajib diisi.";
                }
            }

            if ($semesterId === null || $semesterId < 1) {
                $rowErrors[] = 'ID Semester harus berupa angka yang valid.';
            } elseif ($semesterId !== $activeSemester->id) {
                $rowErrors[] = "ID Semester harus sesuai semester aktif (ID {$activeSemester->id}).";
            }

            $course = $courseCode === '' ? null : $courseByCode->get(strtoupper($courseCode));
            $lecturer = $lecturerCode === '' ? null : $lecturerByCode->get(strtoupper($lecturerCode));
            $room = $roomCode === '' ? null : $roomByCode->get(strtoupper($roomCode));

            if ($courseCode !== '' && $course === null) {
                $rowErrors[] = "Kode Mata Kuliah '{$courseCode}' tidak ditemukan di Master Mata Kuliah.";
            }

            if ($lecturerCode !== '' && $lecturer === null) {
                $rowErrors[] = "Kode Dosen '{$lecturerCode}' tidak ditemukan atau dosen tidak aktif.";
            }

            if ($roomCode !== '' && $room === null) {
                $rowErrors[] = "Kode Ruangan '{$roomCode}' tidak ditemukan di master ruang kuliah.";
            }

            $day = null;
            foreach ($validDays as $validDay) {
                if (strcasecmp($dayInput, $validDay) === 0) {
                    $day = $validDay;
                    break;
                }
            }

            if ($dayInput !== '' && $day === null) {
                $rowErrors[] = 'Hari harus diisi dengan nama hari yang valid, misalnya Senin.';
            }

            $startPeriod = $this->normalizePeriod($values['jam_ke_mulai'] ?? null);
            $endPeriod = $this->normalizePeriod($values['jam_ke_selesai'] ?? null);

            if ($startPeriod === null || $startPeriod < 1 || $startPeriod > 12) {
                $rowErrors[] = 'Jam Ke Mulai harus berupa angka antara 1 dan 12.';
            }

            if ($endPeriod === null || $endPeriod < 1 || $endPeriod > 12) {
                $rowErrors[] = 'Jam Ke Selesai harus berupa angka antara 1 dan 12.';
            } elseif ($startPeriod !== null && $endPeriod < $startPeriod) {
                $rowErrors[] = 'Jam Ke Selesai tidak boleh lebih kecil dari Jam Ke Mulai.';
            }

            $startTime = $this->normalizeTime($values['jam_mulai'] ?? null);
            $endTime = $this->normalizeTime($values['jam_selesai'] ?? null);

            if ($startTime === null) {
                $rowErrors[] = 'Jam Mulai harus berformat HH:MM atau HH:MM:SS.';
            }

            if ($endTime === null) {
                $rowErrors[] = 'Jam Selesai harus berformat HH:MM atau HH:MM:SS.';
            } elseif ($startTime !== null && $endTime <= $startTime) {
                $rowErrors[] = 'Jam Selesai harus lebih besar dari Jam Mulai.';
            }

            if ($program !== '' && mb_strlen($program) > 50) {
                $rowErrors[] = 'Program Studi maksimal 50 karakter.';
            }

            if ($class !== '' && mb_strlen($class) > 50) {
                $rowErrors[] = 'Kelas maksimal 50 karakter.';
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $rowError) {
                    $errors[] = "Baris {$rowNumber}: {$rowError}";
                }

                continue;
            }

            $schedules[] = [
                'row_number' => $rowNumber,
                'semester_id' => $semesterId,
                'ruangan_id' => $room->id,
                'dosen_id' => $lecturer->id,
                'mata_kuliah_id' => $course->id,
                'kode_ruangan' => $room->kode_ruangan,
                'hari' => $day,
                'jam_ke_mulai' => $startPeriod,
                'jam_ke_selesai' => $endPeriod,
                'jam_mulai' => $startTime,
                'jam_selesai' => $endTime,
                'prodi' => $program,
                'kelas' => $class,
            ];
        }

        if ($errors !== []) {
            return back()->with('import_errors', $errors);
        }

        $roomIds = array_values(array_unique(array_column($schedules, 'ruangan_id')));
        $days = array_values(array_unique(array_column($schedules, 'hari')));
        $existingSchedules = Jadwal::query()
            ->where('semester_id', $activeSemester->id)
            ->whereIn('ruangan_id', $roomIds)
            ->whereIn('hari', $days)
            ->get(['ruangan_id', 'hari', 'jam_mulai', 'jam_selesai']);
        $acceptedSchedules = [];

        foreach ($schedules as $schedule) {
            $conflictsWithExisting = $existingSchedules->contains(
                fn (Jadwal $existing): bool => (int) $existing->ruangan_id === $schedule['ruangan_id']
                    && $existing->hari === $schedule['hari']
                    && $this->timesOverlap(
                        $schedule['jam_mulai'],
                        $schedule['jam_selesai'],
                        (string) $existing->jam_mulai,
                        (string) $existing->jam_selesai
                    )
            );
            $conflictsWithinFile = collect($acceptedSchedules)->contains(
                fn (array $accepted): bool => (int) $accepted['ruangan_id'] === $schedule['ruangan_id']
                    && $accepted['hari'] === $schedule['hari']
                    && $this->timesOverlap(
                        $schedule['jam_mulai'],
                        $schedule['jam_selesai'],
                        $accepted['jam_mulai'],
                        $accepted['jam_selesai']
                    )
            );

            if ($conflictsWithExisting || $conflictsWithinFile) {
                $errors[] = "Baris {$schedule['row_number']}: jadwal bentrok dengan jadwal lain di ruang {$schedule['kode_ruangan']} pada hari {$schedule['hari']}.";

                continue;
            }

            $acceptedSchedules[] = $schedule;
        }

        if ($errors !== []) {
            return back()->with('import_errors', $errors);
        }

        $hasLegacyJamKeColumn = Schema::hasColumn('jadwal', 'jam_ke');

        DB::transaction(function () use ($acceptedSchedules, $hasLegacyJamKeColumn): void {
            foreach ($acceptedSchedules as $schedule) {
                $jadwal = new Jadwal([
                    'ruangan_id' => $schedule['ruangan_id'],
                    'semester_id' => $schedule['semester_id'],
                    'dosen_id' => $schedule['dosen_id'],
                    'mata_kuliah_id' => $schedule['mata_kuliah_id'],
                    'hari' => $schedule['hari'],
                    'jam_ke_mulai' => $schedule['jam_ke_mulai'],
                    'jam_ke_selesai' => $schedule['jam_ke_selesai'],
                    'jam_mulai' => $schedule['jam_mulai'],
                    'jam_selesai' => $schedule['jam_selesai'],
                    'prodi' => $schedule['prodi'],
                    'kelas' => $schedule['kelas'],
                ]);
                if ($hasLegacyJamKeColumn) {
                    $jadwal->setAttribute('jam_ke', $schedule['jam_ke_mulai']);
                }
                $jadwal->save();
            }
        });

        return redirect()
            ->route('jadwal.index')
            ->with('success', count($acceptedSchedules).' jadwal berhasil diimpor.');
    }

    private function spreadsheetCellToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) && floor($value) === $value) {
            return trim((string) (int) $value);
        }

        return trim((string) $value);
    }

    private function normalizePeriod(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $period = (float) $value;

        if (! is_finite($period) || floor($period) !== $period) {
            return null;
        }

        return (int) $period;
    }

    private function normalizeTime(mixed $value): ?string
    {
        if (is_float($value) && $value >= 0 && $value < 1) {
            $seconds = (int) round($value * 86400) % 86400;

            return sprintf(
                '%02d:%02d:%02d',
                intdiv($seconds, 3600),
                intdiv($seconds % 3600, 60),
                $seconds % 60
            );
        }

        $time = trim((string) $value);

        if (! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $time, $matches)) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];
        $second = isset($matches[3]) ? (int) $matches[3] : 0;

        if ($hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
    }

    private function timesOverlap(string $firstStart, string $firstEnd, string $secondStart, string $secondEnd): bool
    {
        $normalizedSecondStart = $this->normalizeTime($secondStart);
        $normalizedSecondEnd = $this->normalizeTime($secondEnd);

        return $normalizedSecondStart !== null
            && $normalizedSecondEnd !== null
            && $firstStart < $normalizedSecondEnd
            && $firstEnd > $normalizedSecondStart;
    }

    public function store(Request $request)
    {
        $activeSemester = Semester::where('status', 'aktif')->first();

        if (! $activeSemester) {
            return back()->withInput()->withErrors([
                'semester_id' => 'Tidak ada semester aktif. Aktifkan semester terlebih dahulu.',
            ]);
        }

        $validated = $request->validate([
            'ruangan_id' => [
                'required',
                Rule::exists('ruangan', 'id')->where('kategori', Ruangan::KATEGORI_KULIAH),
            ],
            'dosen_id' => 'required|exists:master_dosen,id',
            'mata_kuliah_id' => 'required|exists:master_mata_kuliah,id',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'jam_ke_mulai' => 'required|integer|min:1|max:12',
            'jam_ke_selesai' => 'required|integer|min:1|max:12|gte:jam_ke_mulai',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'prodi' => 'required|string|max:50',
            'kelas' => 'required|string|max:50',
        ], [
            'ruangan_id.exists' => 'Ruangan yang dipilih harus berupa ruang kuliah aktif.',
        ]);
        $validated['semester_id'] = $activeSemester->id;

        // Check for room schedule conflict on the same day
        $conflict = Jadwal::with(['mataKuliah', 'ruangan'])
            ->where('semester_id', $activeSemester->id)
            ->where('ruangan_id', $validated['ruangan_id'])
            ->where('hari', $validated['hari'])
            ->where(function ($q) use ($validated) {
                $q->where(function ($inner) use ($validated) {
                    $inner->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                });
            })
            ->first();

        if ($conflict) {
            $mkName = $conflict->mataKuliah->nama_mata_kuliah ?? 'Mata Kuliah Lain';

            return back()->withInput()->withErrors([
                'jam_mulai' => "Konflik Jadwal: Ruangan sudah digunakan untuk '{$mkName}' ({$conflict->jam_range}) pada hari {$conflict->hari}.",
            ]);
        }

        Jadwal::create($validated);

        return redirect()->route('jadwal.index')->with('success', 'Jadwal perkuliahan berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $jadwal = Jadwal::findOrFail($id);

        $validated = $request->validate([
            'ruangan_id' => [
                'required',
                Rule::exists('ruangan', 'id')->where('kategori', Ruangan::KATEGORI_KULIAH),
            ],
            'dosen_id' => 'required|exists:master_dosen,id',
            'mata_kuliah_id' => 'required|exists:master_mata_kuliah,id',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'jam_ke_mulai' => 'required|integer|min:1|max:12',
            'jam_ke_selesai' => 'required|integer|min:1|max:12|gte:jam_ke_mulai',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'prodi' => 'required|string|max:50',
            'kelas' => 'required|string|max:50',
        ], [
            'ruangan_id.exists' => 'Ruangan yang dipilih harus berupa ruang kuliah aktif.',
        ]);

        // Check for room conflict excluding current schedule
        $conflict = Jadwal::with('mataKuliah')
            ->where('id', '!=', $id)
            ->where('semester_id', $jadwal->semester_id)
            ->where('ruangan_id', $validated['ruangan_id'])
            ->where('hari', $validated['hari'])
            ->where(function ($q) use ($validated) {
                $q->where(function ($inner) use ($validated) {
                    $inner->where('jam_mulai', '<', $validated['jam_selesai'])
                        ->where('jam_selesai', '>', $validated['jam_mulai']);
                });
            })
            ->first();

        if ($conflict) {
            $mkName = $conflict->mataKuliah->nama_mata_kuliah ?? 'Mata Kuliah Lain';

            return back()->withInput()->withErrors([
                'jam_mulai' => "Konflik Jadwal: Ruangan sudah digunakan untuk '{$mkName}' ({$conflict->jam_range}) pada hari {$conflict->hari}.",
            ]);
        }

        $jadwal->update($validated);

        return redirect()->route('jadwal.index')->with('success', 'Jadwal perkuliahan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $jadwal = Jadwal::findOrFail($id);

        if ($jadwal->sesiKelas()->count() > 0) {
            $jadwal->sesiKelas()->delete();
        }

        $jadwal->delete();

        return redirect()->route('jadwal.index')->with('success', 'Jadwal perkuliahan berhasil dihapus!');
    }

    public function bulkDestroySelected(Request $request): RedirectResponse
    {
        $validated = $this->validateBulkDeleteRequest($request, [
            'jadwal_ids' => ['required', 'array', 'min:1', 'max:10'],
            'jadwal_ids.*' => ['required', 'integer', 'distinct', 'exists:jadwal,id'],
            ...$this->scheduleFilterValidationRules($request),
        ]);
        if ($validated instanceof RedirectResponse) {
            return $validated;
        }

        $filters = array_intersect_key($validated, array_flip(['search', 'hari', 'ruangan_id', 'semester_id']));
        $semesterId = (string) ($validated['semester_id'] ?? Semester::where('status', 'aktif')->value('id') ?? 'all');
        $query = $this->filteredScheduleQuery($request, $semesterId)
            ->whereIn('id', $validated['jadwal_ids']);

        if ((clone $query)->count() !== count($validated['jadwal_ids'])) {
            return redirect()
                ->route('jadwal.index', $filters)
                ->withErrors(['jadwal_ids' => 'Pilihan jadwal sudah berubah atau tidak sesuai dengan filter aktif. Muat ulang halaman lalu pilih kembali.'], 'bulkDelete');
        }

        $deletedCount = $this->deleteScheduleMatches($query);

        return redirect()
            ->route('jadwal.index', $filters)
            ->with('success', "{$deletedCount} jadwal dan sesi terkait berhasil dihapus.");
    }

    public function bulkDestroyFiltered(Request $request): RedirectResponse
    {
        $validated = $this->validateBulkDeleteRequest($request, $this->scheduleFilterValidationRules($request));
        if ($validated instanceof RedirectResponse) {
            return $validated;
        }

        $filters = array_intersect_key($validated, array_flip(['search', 'hari', 'ruangan_id', 'semester_id']));
        $semesterId = (string) ($validated['semester_id'] ?? Semester::where('status', 'aktif')->value('id') ?? 'all');
        $deletedCount = $this->deleteScheduleMatches(
            $this->filteredScheduleQuery($request, $semesterId)
        );

        if ($deletedCount === 0) {
            return redirect()
                ->route('jadwal.index', $filters)
                ->with('info', 'Tidak ada jadwal yang sesuai dengan filter untuk dihapus.');
        }

        return redirect()
            ->route('jadwal.index', $filters)
            ->with('success', "{$deletedCount} jadwal dan sesi terkait berhasil dihapus.");
    }

    private function scheduleFilterValidationRules(Request $request): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'hari' => ['nullable', Rule::in(['all', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'ruangan_id' => [
                'nullable',
                Rule::when($request->input('ruangan_id') === 'all', ['in:all'], ['integer', 'exists:ruangan,id']),
            ],
            'semester_id' => [
                'nullable',
                Rule::when($request->input('semester_id') === 'all', ['in:all'], ['integer', 'exists:semesters,id']),
            ],
        ];
    }

    private function validateBulkDeleteRequest(Request $request, array $rules): array|RedirectResponse
    {
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $filterValidator = Validator::make(
                $request->only(['search', 'hari', 'ruangan_id', 'semester_id']),
                $this->scheduleFilterValidationRules($request)
            );
            $filters = $filterValidator->passes() ? $filterValidator->validated() : [];

            return redirect()
                ->route('jadwal.index', $filters)
                ->withErrors($validator, 'bulkDelete')
                ->withInput();
        }

        return $validator->validated();
    }

    private function filteredScheduleQuery(Request $request, string $selectedSemesterId): Builder
    {
        $query = Jadwal::query();

        if ($selectedSemesterId !== 'all') {
            $query->where('semester_id', $selectedSemesterId);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $query) use ($search): void {
                $query->where('prodi', 'like', "%{$search}%")
                    ->orWhere('kelas', 'like', "%{$search}%")
                    ->orWhereHas('mataKuliah', function (Builder $query) use ($search): void {
                        $query->where('nama_mata_kuliah', 'like', "%{$search}%")
                            ->orWhere('kode_mata_kuliah', 'like', "%{$search}%");
                    })
                    ->orWhereHas('dosen', function (Builder $query) use ($search): void {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })
                    ->orWhereHas('ruangan', function (Builder $query) use ($search): void {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode_ruangan', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('hari') && $request->input('hari') !== 'all') {
            $query->where('hari', $request->input('hari'));
        }

        if ($request->filled('ruangan_id') && $request->input('ruangan_id') !== 'all') {
            $query->where('ruangan_id', $request->input('ruangan_id'));
        }

        return $query;
    }

    private function deleteScheduleMatches(Builder $query): int
    {
        return DB::transaction(function () use ($query): int {
            $deletedCount = 0;

            $query->select('id')->orderBy('id')->chunkById(100, function ($schedules) use (&$deletedCount): void {
                $scheduleIds = $schedules->modelKeys();
                SesiKelas::whereIn('jadwal_id', $scheduleIds)->delete();
                $deletedCount += Jadwal::whereIn('id', $scheduleIds)->delete();
            });

            return $deletedCount;
        });
    }
}
