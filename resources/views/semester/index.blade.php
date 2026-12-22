@extends('layouts.app')

@section('title', 'Master Semester')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Master Semester</h2>
        <p class="mt-1 text-sm text-slate-500">Kelola semester aktif tanpa menghapus jadwal maupun riwayat sesi.</p>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if (session('active_semester_warning'))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            <p class="font-bold">Semester {{ session('active_semester_warning.nama') }} masih aktif.</p>
            <p class="mt-1">Nonaktifkan semester tersebut terlebih dahulu sebelum membuat atau mengaktifkan semester lain.</p>
            <form action="{{ route('semester.deactivate', session('active_semester_warning.id')) }}" method="POST" class="mt-3">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
                    Nonaktifkan Semester Aktif
                </button>
            </form>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
        <h3 class="text-sm font-extrabold text-slate-900">Buat Semester Baru</h3>
        <form action="{{ route('semester.store') }}" method="POST" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            <div class="w-full max-w-md">
                <label for="semester_nama" class="mb-1.5 block text-xs font-bold text-slate-700">Nama Semester</label>
                <input
                    id="semester_nama"
                    name="nama"
                    type="text"
                    value="{{ old('nama') }}"
                    placeholder="Contoh: 2026/2027 Genap"
                    required
                    maxlength="100"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700">
                Buat dan Aktifkan
            </button>
        </form>
        <p class="mt-2 text-xs text-slate-500">Jika masih ada semester aktif, sistem akan meminta Anda menonaktifkannya terlebih dahulu.</p>
    </section>

    <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 class="text-sm font-extrabold text-slate-900">Daftar Semester</h3>
            @if ($activeSemester)
                <p class="mt-1 text-xs text-slate-500">
                    Satu semester aktif pada satu waktu. Nonaktifkan {{ $activeSemester->nama }} sebelum mengaktifkan semester lain.
                </p>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Jumlah Jadwal</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($semesters as $semester)
                        <tr>
                            <td class="px-5 py-4 font-mono text-xs text-slate-500">{{ $semester->id }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $semester->nama }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $semester->isAktif() ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($semester->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $semester->jadwal_count }}</td>
                            <td class="px-5 py-4 text-right">
                                @if ($semester->isAktif())
                                    <form action="{{ route('semester.deactivate', $semester) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-amber-200 px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50">
                                            Nonaktifkan
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('semester.activate', $semester) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            id="activate-semester-{{ $semester->id }}"
                                            type="submit"
                                            @disabled($activeSemester)
                                            @if ($activeSemester) title="Nonaktifkan semester aktif terlebih dahulu" @endif
                                            class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            Aktifkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada data semester.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
