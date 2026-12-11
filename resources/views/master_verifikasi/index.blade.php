@extends('layouts.app')

@section('title', 'Master Verifikasi')

@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Master Verifikasi</h2>
            <p class="text-sm text-slate-500 mt-1">Pilihan status kehadiran kelas yang digunakan saat verifikasi melalui CCTV.</p>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">ID</th>
                            <th class="px-5 py-3">Status Kehadiran</th>
                            <th class="px-5 py-3">Status Data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($masterVerifikasiList as $masterVerifikasi)
                            <tr>
                                <td class="px-5 py-4 font-mono text-xs text-slate-500">{{ $masterVerifikasi->id }}</td>
                                <td class="px-5 py-4 font-semibold text-slate-800">{{ $masterVerifikasi->nama }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $masterVerifikasi->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($masterVerifikasi->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
