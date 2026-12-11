@extends('layouts.app')

@section('title', 'Master Mata Kuliah')

@section('content')
<div class="space-y-6">

    <!-- PAGE HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Master Data Mata Kuliah</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Kelola data kurikulum, kode mata kuliah, dan nama mata kuliah perkuliahan.</p>
        </div>

        <button onclick="openAddMKModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs sm:text-sm shadow-md shadow-blue-500/20 transition-all hover:-translate-y-0.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tambah Mata Kuliah</span>
        </button>
    </div>

    @if (session('import_errors'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <p class="font-bold">Jadwal belum diimpor. Perbaiki masalah berikut; tidak ada data dari file yang disimpan:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach (session('import_errors') as $importError)
                    <li>{{ $importError }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errors->has('jadwal_file'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            {{ $errors->first('jadwal_file') }}
        </div>
    @endif

    <section class="rounded-3xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs">
        <div class="mb-4">
            <h3 class="text-sm font-extrabold text-slate-900">Template Jadwal Perkuliahan</h3>
            <p class="mt-1 text-xs text-slate-500">
                Unduh template, isi dengan kode dari Master Data, lalu unggah. Jika ada kesalahan atau jadwal bentrok, seluruh file dibatalkan.
            </p>
        </div>

        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('mata-kuliah.jadwal-template', ['format' => 'xlsx']) }}"
                    class="inline-flex items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2.5 text-xs font-bold text-blue-700 transition-colors hover:bg-blue-100"
                >
                    Unduh Template Excel
                </a>
            </div>

            <form
                action="{{ route('mata-kuliah.import-jadwal') }}"
                method="POST"
                enctype="multipart/form-data"
                class="flex flex-col gap-2 sm:flex-row sm:items-end"
            >
                @csrf
                <div>
                    <label for="jadwal_file" class="mb-1.5 block text-xs font-bold text-slate-700">Pilih file Excel (.xlsx)</label>
                    <input
                        id="jadwal_file"
                        type="file"
                        name="jadwal_file"
                        accept=".xlsx"
                        required
                        class="block w-full max-w-sm text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                    >
                </div>
                <button
                    type="submit"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-emerald-700"
                >
                    Upload Jadwal
                </button>
            </form>
        </div>
    </section>

    <!-- TABLE CARD -->
    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-5">
        
        <!-- Search and count bar -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pb-1">
            <form action="{{ route('mata-kuliah.index') }}" method="GET" class="w-full sm:w-80">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                        </svg>
                    </span>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Cari kode MK (BD101) atau nama..." 
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    >
                </div>
            </form>

            <div class="text-xs text-slate-500 font-medium">
                Total: <span class="font-bold text-slate-800">{{ $totalMataKuliah }}</span> Mata Kuliah Terdaftar
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200/80 text-slate-400 font-bold text-[11px] uppercase tracking-wider">
                        <th class="pb-3.5 px-3 w-12 text-center">No</th>
                        <th class="pb-3.5 px-4 w-36">Kode MK</th>
                        <th class="pb-3.5 px-4">Nama Mata Kuliah</th>
                        <th class="pb-3.5 px-4 text-center">Jadwal Perkuliahan</th>
                        <th class="pb-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($mataKuliahList as $index => $item)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-3 text-center text-slate-400 font-medium text-xs">
                                {{ $mataKuliahList->firstItem() + $index }}
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200/60">
                                    {{ $item->kode_mata_kuliah }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-bold text-slate-800">
                                {{ $item->nama_mata_kuliah }}
                            </td>
                            <td class="py-4 px-4 text-center">
                                @php
                                    $scheduleDetails = $item->jadwal
                                        ->map(static fn (\App\Models\Jadwal $jadwal): array => [
                                            'hari' => $jadwal->hari,
                                            'jam_ke' => $jadwal->jam_ke_range,
                                            'waktu' => $jadwal->jam_range,
                                            'kode_ruangan' => $jadwal->ruangan?->kode_ruangan ?? '-',
                                            'ruangan' => $jadwal->ruangan?->nama ?? '-',
                                            'dosen' => $jadwal->dosen?->nama ?? '-',
                                            'kelas' => "{$jadwal->prodi} - {$jadwal->kelas}",
                                        ])
                                        ->values()
                                        ->toJson();
                                @endphp
                                <button
                                    type="button"
                                    data-schedule-modal-trigger
                                    data-course-name="{{ $item->nama_mata_kuliah }}"
                                    data-schedules="{{ $scheduleDetails }}"
                                    onclick="openJadwalMataKuliahModal(this)"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition-colors"
                                    aria-label="Lihat jadwal mata kuliah {{ $item->nama_mata_kuliah }}"
                                >
                                    {{ $item->jadwal_count }} Jadwal Aktif
                                </button>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button 
                                        type="button" 
                                        onclick="openEditMKModal({{ json_encode($item) }})" 
                                        class="p-2 rounded-xl text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors"
                                        title="Edit Mata Kuliah"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </button>

                                    <form action="{{ route('mata-kuliah.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus mata kuliah ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Mata Kuliah">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400 text-xs">
                                Tidak ada data mata kuliah yang sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t border-slate-100">
            {{ $mataKuliahList->links() }}
        </div>
    </div>

</div>

<div
    id="jadwalMataKuliahModal"
    class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center z-50 hidden p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="jadwalMataKuliahModalTitle"
    onclick="if (event.target === this) closeJadwalMataKuliahModal()"
>
    <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-2xl w-full max-h-[85vh] overflow-y-auto shadow-2xl border border-slate-100">
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100 mb-5">
            <div>
                <h3 id="jadwalMataKuliahModalTitle" class="text-lg font-extrabold text-slate-900">Jadwal Perkuliahan</h3>
                <p id="jadwalMataKuliahModalCount" class="text-xs text-slate-500 mt-1"></p>
            </div>
            <button
                id="closeJadwalMataKuliahModal"
                type="button"
                onclick="closeJadwalMataKuliahModal()"
                class="w-8 h-8 shrink-0 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-sm font-bold"
                aria-label="Tutup daftar jadwal"
            >&times;</button>
        </div>
        <div id="jadwalMataKuliahModalList" class="space-y-3"></div>
    </div>
</div>

<!-- MODAL TAMBAH MATA KULIAH -->
<div id="addMKModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full mx-4 shadow-2xl border border-slate-100 transform transition-all">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-5">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Tambah Mata Kuliah Baru</h3>
                <p class="text-xs text-slate-400">Input kode unik dan nama mata kuliah</p>
            </div>
            <button onclick="closeAddMKModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-sm font-bold">&times;</button>
        </div>

        <form action="{{ route('mata-kuliah.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kode Mata Kuliah</label>
                <input 
                    type="text" 
                    name="kode_mata_kuliah" 
                    required 
                    placeholder="Contoh: BD101, PW201" 
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono font-bold uppercase text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                >
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Nama Mata Kuliah</label>
                <input 
                    type="text" 
                    name="nama_mata_kuliah" 
                    required 
                    placeholder="Contoh: Basis Data, Pemrograman Web" 
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                >
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeAddMKModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold text-xs hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all">
                    Simpan Mata Kuliah
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT MATA KULIAH -->
<div id="editMKModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full mx-4 shadow-2xl border border-slate-100 transform transition-all">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-5">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Edit Mata Kuliah</h3>
                <p class="text-xs text-slate-400">Perbarui kode atau nama mata kuliah</p>
            </div>
            <button onclick="closeEditMKModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-sm font-bold">&times;</button>
        </div>

        <form id="editMKForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kode Mata Kuliah</label>
                <input 
                    type="text" 
                    id="edit_kode_mk" 
                    name="kode_mata_kuliah" 
                    required 
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono font-bold uppercase text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                >
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Nama Mata Kuliah</label>
                <input 
                    type="text" 
                    id="edit_nama_mk" 
                    name="nama_mata_kuliah" 
                    required 
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                >
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeEditMKModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold text-xs hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    let lastJadwalModalTrigger = null;

    function openJadwalMataKuliahModal(button) {
        const schedules = JSON.parse(button.dataset.schedules || '[]');
        const modal = document.getElementById('jadwalMataKuliahModal');
        const scheduleList = document.getElementById('jadwalMataKuliahModalList');

        lastJadwalModalTrigger = button;
        document.getElementById('jadwalMataKuliahModalTitle').textContent = button.dataset.courseName;
        document.getElementById('jadwalMataKuliahModalCount').textContent = `${schedules.length} jadwal perkuliahan`;
        scheduleList.replaceChildren();

        if (schedules.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'py-8 text-center text-sm text-slate-500';
            emptyMessage.textContent = 'Belum ada jadwal untuk mata kuliah ini.';
            scheduleList.appendChild(emptyMessage);
        }

        schedules.forEach((schedule) => {
            const scheduleCard = document.createElement('article');
            scheduleCard.className = 'rounded-2xl border border-slate-200 bg-slate-50 p-4';

            const scheduleTitle = document.createElement('h4');
            scheduleTitle.className = 'font-bold text-sm text-slate-900';
            scheduleTitle.textContent = `${schedule.hari} · ${schedule.jam_ke}`;

            const scheduleTime = document.createElement('p');
            scheduleTime.className = 'mt-1 text-xs font-medium text-slate-600';
            scheduleTime.textContent = `${schedule.waktu} · Ruang ${schedule.kode_ruangan} - ${schedule.ruangan}`;

            const scheduleDetails = document.createElement('p');
            scheduleDetails.className = 'mt-1 text-xs text-slate-500';
            scheduleDetails.textContent = `Dosen: ${schedule.dosen} · ${schedule.kelas}`;

            scheduleCard.append(scheduleTitle, scheduleTime, scheduleDetails);
            scheduleList.appendChild(scheduleCard);
        });

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        document.getElementById('closeJadwalMataKuliahModal').focus();
    }

    function closeJadwalMataKuliahModal() {
        const modal = document.getElementById('jadwalMataKuliahModal');

        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        lastJadwalModalTrigger?.focus();
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !document.getElementById('jadwalMataKuliahModal').classList.contains('hidden')) {
            closeJadwalMataKuliahModal();
        }
    });

    function openAddMKModal() {
        document.getElementById('addMKModal').classList.remove('hidden');
    }
    function closeAddMKModal() {
        document.getElementById('addMKModal').classList.add('hidden');
    }

    function openEditMKModal(item) {
        const form = document.getElementById('editMKForm');
        form.action = `/mata-kuliah/${item.id}`;
        document.getElementById('edit_kode_mk').value = item.kode_mata_kuliah || '';
        document.getElementById('edit_nama_mk').value = item.nama_mata_kuliah || '';
        document.getElementById('editMKModal').classList.remove('hidden');
    }
    function closeEditMKModal() {
        document.getElementById('editMKModal').classList.add('hidden');
    }
</script>
@endpush
