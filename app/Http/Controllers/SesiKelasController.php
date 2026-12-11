<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Semester;
use App\Models\SesiKelas;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SesiKelasController extends Controller
{
    private function getIndonesianMonthLabel(Carbon $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return "{$months[$date->month]} {$date->year}";
    }

    public function index(Request $request): View
    {
        $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $selectedMonth = $request->input('bulan', now()->format('Y-m'));
        $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $sesiList = SesiKelas::with([
            'jadwal.ruangan',
            'jadwal.dosen',
            'jadwal.mataKuliah',
            'verifikator',
            'masterVerifikasi',
        ])
            ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('jadwal_id')
            ->get();

        $totalSesi = $sesiList->count();
        $totalTerverifikasi = $sesiList->where('status_verifikasi', 'terverifikasi')->count();
        $totalBelum = $totalSesi - $totalTerverifikasi;
        $activeSemester = Semester::where('status', 'aktif')->first();
        $monthLabel = $this->getIndonesianMonthLabel($monthStart);

        return view('sesi.index', compact(
            'selectedMonth',
            'monthStart',
            'monthLabel',
            'sesiList',
            'totalSesi',
            'totalTerverifikasi',
            'totalBelum',
            'activeSemester'
        ));
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);

        $activeSemester = Semester::where('status', 'aktif')->first();

        if (! $activeSemester) {
            return redirect()
                ->route('sesi.index', ['bulan' => $validated['bulan']])
                ->withErrors(['bulan' => 'Belum ada semester aktif. Aktifkan semester terlebih dahulu.']);
        }

        $monthStart = Carbon::createFromFormat('Y-m', $validated['bulan'])->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $weekdays = [];

        for ($date = $monthStart->copy(); $date->lte($monthEnd); $date->addDay()) {
            $weekdays[] = SesiKelas::getIndonesianDayName($date);
        }

        $scheduleCount = Jadwal::where('semester_id', $activeSemester->id)
            ->whereIn('hari', array_unique($weekdays))
            ->count();

        if ($scheduleCount === 0) {
            return redirect()
                ->route('sesi.index', ['bulan' => $validated['bulan']])
                ->withErrors(['bulan' => "Tidak ada jadwal pada semester {$activeSemester->nama} untuk bulan tersebut."]);
        }

        $createdCount = SesiKelas::generateForMonth($monthStart, $activeSemester->id);
        $monthLabel = $this->getIndonesianMonthLabel($monthStart);

        $message = $createdCount > 0
            ? "{$createdCount} sesi berhasil dibuat untuk {$monthLabel}."
            : "Semua sesi untuk {$monthLabel} sudah tersedia.";

        return redirect()
            ->route('sesi.index', ['bulan' => $validated['bulan']])
            ->with('success', $message);
    }
}
