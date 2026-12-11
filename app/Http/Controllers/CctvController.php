<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\MasterVerifikasi;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiKelas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CctvController extends Controller
{
    private function isPlayableCctvStream(?string $streamUrl): bool
    {
        if (blank($streamUrl)) {
            return false;
        }

        $normalized = trim($streamUrl);

        if (str_contains($normalized, 'localhost/cctv') || str_contains($normalized, '127.0.0.1/cctv')) {
            return false;
        }

        $supportedPatterns = [
            '/\.m3u8(?:\?.*)?$/i',
            '/\.(mp4|webm|ogg|mov|m4v)(?:\?.*)?$/i',
        ];

        foreach ($supportedPatterns as $pattern) {
            if (preg_match($pattern, $normalized)) {
                return true;
            }
        }

        return false;
    }

    private function getIndonesianFormattedDate(Carbon $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        return "{$date->format('d')} {$months[$date->month]} {$date->format('Y')}";
    }

    private function getIndonesianDay($dayName): string
    {
        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        return $days[$dayName] ?? $dayName;
    }

    public function index(Request $request)
    {
        $selectedRoomId = $request->input('ruangan_id');
        $selectedKategori = $request->input('kategori');

        if (! in_array($selectedKategori, [Ruangan::KATEGORI_KULIAH, Ruangan::KATEGORI_NON_KULIAH, 'all'], true)) {
            $requestedRoom = $selectedRoomId ? Ruangan::find($selectedRoomId) : null;
            $selectedKategori = $requestedRoom?->kategori ?? Ruangan::KATEGORI_KULIAH;
        }

        $kuliahCount = Ruangan::kuliah()->count();
        $nonKuliahCount = Ruangan::nonKuliah()->count();
        $allCount = $kuliahCount + $nonKuliahCount;

        $allRuanganQuery = Ruangan::orderBy('id', 'asc');
        if ($selectedKategori !== 'all') {
            $allRuanganQuery->where('kategori', $selectedKategori);
        }
        $allRuangan = $allRuanganQuery->get();

        // Get sorted unique list of floors within the active category
        $daftarLantai = $allRuangan
            ->pluck('lokasi')
            ->filter(fn ($lok) => filled($lok))
            ->unique()
            ->sort(function ($a, $b) {
                preg_match('/\d+/', $a, $mA);
                preg_match('/\d+/', $b, $mB);
                $numA = isset($mA[0]) ? (int) $mA[0] : 0;
                $numB = isset($mB[0]) ? (int) $mB[0] : 0;
                if ($numA === $numB) {
                    return strcmp($a, $b);
                }
                return $numA <=> $numB;
            })
            ->values();

        $selectedLantai = $request->input('lantai');
        $ruanganList = $allRuangan;
        if ($request->filled('lantai') && $request->lantai !== 'all') {
            $ruanganList = $allRuangan->filter(function ($r) use ($selectedLantai) {
                return stripos($r->lokasi ?? '', $selectedLantai) !== false;
            })->values();
        }

        if ($selectedRoomId && $ruanganList->contains('id', $selectedRoomId)) {
            $selectedRoom = $ruanganList->firstWhere('id', $selectedRoomId);
        } else {
            $selectedRoom = $ruanganList->first() ?? $allRuangan->first();
        }
        $isSelectedRoomPlayable = $selectedRoom ? $this->isPlayableCctvStream($selectedRoom->link_stream_cctv ?? null) : false;

        // Mode grid dinonaktifkan sementara (jangan dihapus)
        // $viewMode = $request->input('mode', 'single');
        $viewMode = 'single';

        $now = now();
        $currentTime = $now->format('H:i:s');
        $currentHari = $this->getIndonesianDay($now->format('l'));
        $todayDate = $now->format('Y-m-d');
        $currentMonth = $now->format('Y-m');
        $formattedDate = $this->getIndonesianFormattedDate($now);
        $activeSemesterId = Semester::where('status', 'aktif')->value('id');
        $hasCurrentOrUpcomingSchedule = $selectedRoom && $activeSemesterId
            ? Jadwal::where('ruangan_id', $selectedRoom->id)
                ->where('semester_id', $activeSemesterId)
                ->where('hari', $currentHari)
                ->where('jam_selesai', '>=', $currentTime)
                ->exists()
            : false;

        $activeJadwal = null;
        if ($selectedRoom) {
            $activeJadwal = Jadwal::with(['dosen', 'mataKuliah', 'ruangan'])
                ->where('ruangan_id', $selectedRoom->id)
                ->where('semester_id', $activeSemesterId)
                ->where('hari', $currentHari)
                ->whereHas('sesiKelas', fn ($query) => $query->whereDate('tanggal', $todayDate))
                ->where('jam_mulai', '<=', $currentTime)
                ->where('jam_selesai', '>=', $currentTime)
                ->first();

            if (!$activeJadwal) {
                $activeJadwal = Jadwal::with(['dosen', 'mataKuliah', 'ruangan'])
                    ->where('ruangan_id', $selectedRoom->id)
                    ->where('semester_id', $activeSemesterId)
                    ->where('hari', $currentHari)
                    ->whereHas('sesiKelas', fn ($query) => $query->whereDate('tanggal', $todayDate))
                    ->where('jam_mulai', '>', $currentTime)
                    ->orderBy('jam_mulai', 'asc')
                    ->first();
            }
        }

        $sesi = $activeJadwal
            ? SesiKelas::with('masterVerifikasi')
                ->where('jadwal_id', $activeJadwal->id)
                ->whereDate('tanggal', $todayDate)
                ->first()
            : null;

        $allUsers = User::all();
        $masterVerifikasiList = MasterVerifikasi::aktif()->orderBy('id')->get();

        $roomFeeds = $ruanganList->map(function ($r) use ($currentHari, $currentTime, $todayDate, $activeSemesterId) {
            $sch = Jadwal::with(['dosen', 'mataKuliah'])
                ->where('ruangan_id', $r->id)
                ->where('semester_id', $activeSemesterId)
                ->where('hari', $currentHari)
                ->whereHas('sesiKelas', fn ($query) => $query->whereDate('tanggal', $todayDate))
                ->where('jam_mulai', '<=', $currentTime)
                ->where('jam_selesai', '>=', $currentTime)
                ->first();

            if (!$sch) {
                $sch = Jadwal::with(['dosen', 'mataKuliah'])
                    ->where('ruangan_id', $r->id)
                    ->where('semester_id', $activeSemesterId)
                    ->where('hari', $currentHari)
                    ->whereHas('sesiKelas', fn ($query) => $query->whereDate('tanggal', $todayDate))
                    ->where('jam_mulai', '>', $currentTime)
                    ->orderBy('jam_mulai', 'asc')
                    ->first();
            }

            return [
                'ruangan' => $r,
                'jadwal' => $sch,
                'stream_url' => $r->link_stream_cctv ?? null,
                'is_playable' => $this->isPlayableCctvStream($r->link_stream_cctv ?? null),
            ];
        });

        return view('cctv.index', compact(
            'ruanganList',
            'selectedRoom',
            'isSelectedRoomPlayable',
            'activeJadwal',
            'sesi',
            'now',
            'formattedDate',
            'activeSemesterId',
            'hasCurrentOrUpcomingSchedule',
            'currentMonth',
            'allUsers',
            'masterVerifikasiList',
            'viewMode',
            'roomFeeds',
            'daftarLantai',
            'selectedLantai',
            'selectedKategori',
            'kuliahCount',
            'nonKuliahCount',
            'allCount'
        ));
    }

    public function verifikasi(Request $request)
    {
        $validated = $request->validate([
            'sesi_id' => 'required|exists:sesi_kelas,id',
            'jadwal_id' => 'required|exists:jadwal,id',
            'catatan' => 'nullable|string',
            'user_id' => 'nullable|exists:users,id',
            'master_verifikasi_id' => [
                'required',
                Rule::exists('master_verifikasi', 'id')->where('status', 'aktif'),
            ],
        ]);

        $now = now();
        $userId = $validated['user_id'] ?? (Auth::id() ?? 1);
        $sesi = SesiKelas::whereKey($validated['sesi_id'])
            ->where('jadwal_id', $validated['jadwal_id'])
            ->whereDate('tanggal', $now->toDateString())
            ->whereHas('jadwal', fn ($query) => $query->where('semester_id', Semester::where('status', 'aktif')->value('id')))
            ->firstOrFail();

        $sesi->status_verifikasi = 'terverifikasi';
        $sesi->catatan = $validated['catatan'] ?? null;
        $sesi->master_verifikasi_id = $validated['master_verifikasi_id'];
        $sesi->diverifikasi_oleh = $userId;
        $sesi->diverifikasi_pada = $now;
        $sesi->save();

        $jadwal = Jadwal::with(['mataKuliah', 'ruangan', 'dosen'])->find($validated['jadwal_id']);
        $mkName = $jadwal->mataKuliah->nama_mata_kuliah ?? 'Mata Kuliah';
        $dosenName = $jadwal->dosen->nama ?? 'Dosen';
        $roomName = $jadwal->ruangan->nama ?? 'Ruangan';

        return back()->with('verified_success', [
            'title' => 'Verifikasi Berhasil!',
            'message' => "Kelas {$mkName} oleh {$dosenName} di {$roomName} berhasil diverifikasi sebagai berjalan.",
            'waktu' => $now->format('d/m/Y H:i:s'),
            'catatan' => $validated['catatan'] ?? 'Terverifikasi sesuai jadwal perkuliahan',
        ]);
    }
}
