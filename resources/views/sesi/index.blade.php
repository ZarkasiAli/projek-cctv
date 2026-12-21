@extends('layouts.app')

@section('title', 'Generate Sesi Kelas')

@section('content')
<div class="space-y-6">

    <!-- PAGE HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Generate & Manajemen Sesi Kelas</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Generate sesi secara manual untuk satu bulan berdasarkan jadwal pada semester aktif.</p>
            @if($activeSemester)
                <p class="mt-1 text-xs font-semibold text-blue-700">Semester aktif: {{ $activeSemester->nama }} (ID {{ $activeSemester->id }})</p>
            @else
                <p class="mt-1 text-xs font-semibold text-amber-700">Belum ada semester aktif.</p>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('bulan'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            {{ $errors->first('bulan') }}
        </div>
    @endif

    <!-- DATE PICKER & ACTION BAR -->
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <form action="{{ route('sesi.index') }}" method="GET" class="flex items-end gap-3">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="status_verifikasi" value="{{ $selectedVerificationStatus }}">
                <div>
                    <label for="sesiBulan" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Pilih Bulan</label>
                    <input
                        type="month"
                        name="bulan"
                        id="sesiBulan"
                        value="{{ $selectedMonth }}"
                        required
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>
                <button type="submit" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    Tampilkan
                </button>
            </form>

            <form action="{{ route('sesi.generate') }}" method="POST">
                @csrf
                <input type="hidden" name="bulan" value="{{ $selectedMonth }}">
                <button
                    type="submit"
                    @disabled(!$activeSemester)
                    class="flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-500/20 transition-all hover:-translate-y-0.5 hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Generate Sesi Bulan Ini
                </button>
            </form>
        </div>
    </div>

    <!-- STAT SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Sesi Kelas</p>
                <p class="text-xl font-extrabold text-slate-800">{{ $totalSesi }} Sesi</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Terverifikasi Berjalan</p>
                <p class="text-xl font-extrabold text-emerald-700">{{ $totalTerverifikasi }} Sesi</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Belum Diverifikasi</p>
                <p class="text-xl font-extrabold text-amber-700">{{ $totalBelum }} Sesi</p>
            </div>
        </div>
    </div>

    <!-- MAIN TABLE: SESI KELAS -->
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-1">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 tracking-tight">
                    Daftar Sesi Perkuliahan: <span class="text-blue-600">{{ $monthLabel }}</span>
                </h3>
                <p class="text-xs text-slate-400">Sesi ditampilkan per tanggal; riwayat sesi tetap tersimpan saat semester dinonaktifkan.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $totalSesi }} hasil ditemukan</span>
        </div>

        <form action="{{ route('sesi.index') }}" method="GET" class="grid grid-cols-1 gap-3 border-y border-slate-100 py-4 sm:grid-cols-[minmax(0,1fr)_12rem_13rem_auto] sm:items-end">
            <input type="hidden" name="bulan" value="{{ $selectedMonth }}">
            <div>
                <label for="sesiSearch" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Cari Sesi</label>
                <input
                    id="sesiSearch"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    maxlength="100"
                    placeholder="Mata kuliah, dosen, ruang, atau kelas"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <div>
                <label for="sesiDate" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Tanggal</label>
                <input
                    id="sesiDate"
                    type="date"
                    name="tanggal"
                    value="{{ $selectedDate }}"
                    min="{{ $monthStart->format('Y-m-d') }}"
                    max="{{ $monthStart->copy()->endOfMonth()->format('Y-m-d') }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <div>
                <label for="sesiVerificationStatus" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Status Verifikasi</label>
                <select
                    id="sesiVerificationStatus"
                    name="status_verifikasi"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                    <option value="all" @selected($selectedVerificationStatus === 'all')>Semua status</option>
                    <option value="belum" @selected($selectedVerificationStatus === 'belum')>Belum diverifikasi</option>
                    <option value="terverifikasi" @selected($selectedVerificationStatus === 'terverifikasi')>Terverifikasi</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-blue-700">
                    Filter
                </button>
                <a
                    href="{{ route('sesi.index', ['bulan' => $selectedMonth]) }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-50"
                >
                    Reset
                </a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200/80 text-slate-400 font-bold text-[11px] uppercase tracking-wider">
                        <th class="pb-3.5 px-3 w-10 text-center">No</th>
                        <th class="pb-3.5 px-3">Tanggal</th>
                        <th class="pb-3.5 px-3">Jam Ke & Waktu</th>
                        <th class="pb-3.5 px-4">Mata Kuliah</th>
                        <th class="pb-3.5 px-4">Dosen Pengampu</th>
                        <th class="pb-3.5 px-3">Ruangan</th>
                        <th class="pb-3.5 px-3">Kelas</th>
                        <th class="pb-3.5 px-3 text-center">Status</th>
                        <th class="pb-3.5 px-3 text-center">Kehadiran</th>
                        <th class="pb-3.5 px-3">Verifikator</th>
                        <th class="pb-3.5 px-3 text-center">CCTV</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($sesiList as $index => $sesi)
                        @php
                            $jadwal = $sesi->jadwal;
                            $isVerified = $sesi->status_verifikasi === 'terverifikasi';
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-3 text-center text-slate-400 font-medium text-xs">
                                {{ $index + 1 }}
                            </td>
                            <td class="py-4 px-3 whitespace-nowrap text-xs font-semibold text-slate-700">
                                {{ $sesi->tanggal->format('d/m/Y') }}
                            </td>
                            <td class="py-4 px-3">
                                <div class="font-mono font-bold text-slate-800 text-xs">{{ $jadwal->jam_range ?? '-' }}</div>
                                <div class="text-[10px] text-blue-600 font-medium">{{ $jadwal->jam_ke_range ?? '-' }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-900">{{ $jadwal->mataKuliah->nama_mata_kuliah ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $jadwal->mataKuliah->kode_mata_kuliah ?? '-' }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-semibold text-slate-800">{{ $jadwal->dosen->nama ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-slate-400">NIP: {{ $jadwal->dosen->nip ?? '-' }}</div>
                            </td>
                            <td class="py-4 px-3">
                                <span class="px-2 py-1 rounded-lg text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200/60">
                                    {{ $jadwal->ruangan->kode_ruangan ?? ('R' . ($jadwal->ruangan_id ?? 1)) }}
                                </span>
                            </td>
                            <td class="py-4 px-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                    {{ $jadwal->prodi ?? '-' }} - {{ $jadwal->kelas ?? '-' }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center">
                                @if($isVerified)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Terverifikasi</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Belum</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-3 text-center">
                                @if($sesi->masterVerifikasi)
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $sesi->masterVerifikasi->nama === 'Hadir' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $sesi->masterVerifikasi->nama }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-3 text-xs text-slate-600">
                                @if($isVerified)
                                    <span class="font-semibold text-slate-800">{{ $sesi->verifikator->nama ?? 'Admin' }}</span>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $sesi->diverifikasi_pada ? $sesi->diverifikasi_pada->format('H:i') : '' }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-3 text-center">
                                <a href="{{ route('cctv.index', ['ruangan_id' => $jadwal->ruangan_id ?? 1]) }}" class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-colors">
                                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <polygon points="23 7 16 12 23 17 23 7"></polygon>
                                        <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                                    </svg>
                                    <span>Pantau</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-12 text-center text-slate-400 text-xs">
                                @if ($selectedDate !== '' || $search !== '' || $selectedVerificationStatus !== 'all')
                                    <p class="text-sm font-bold text-slate-500">Tidak ada sesi yang sesuai dengan filter.</p>
                                    <a href="{{ route('sesi.index', ['bulan' => $selectedMonth]) }}" class="mt-2 inline-flex font-bold text-blue-600 hover:text-blue-700">
                                        Reset filter
                                    </a>
                                @else
                                    <p class="text-sm font-bold text-slate-500">Belum ada sesi kelas untuk bulan {{ $monthLabel }}.</p>
                                    <p class="mt-1">Klik tombol <span class="font-bold text-blue-600">"Generate Sesi Bulan Ini"</span> untuk membuat sesi dari jadwal semester aktif.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
