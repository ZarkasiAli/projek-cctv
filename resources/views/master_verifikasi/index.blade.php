@extends('layouts.app')

@section('title', 'Master Verifikasi')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Master Verifikasi</h2>
                <p class="text-sm text-slate-500 mt-1">Pilihan status kehadiran kelas yang digunakan saat verifikasi melalui CCTV.</p>
            </div>
            @if (auth()->user()->isAdmin())
                <button
                    type="button"
                    onclick="openAddMasterVerifikasiModal()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-500/20 transition-colors hover:bg-blue-700 sm:text-sm"
                >
                    <span aria-hidden="true">+</span>
                    Tambah Status
                </button>
            @endif
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">ID</th>
                            <th class="px-5 py-3">Status Kehadiran</th>
                            <th class="px-5 py-3">Status Data</th>
                            @if (auth()->user()->isAdmin())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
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
                                @if (auth()->user()->isAdmin())
                                    <td class="px-5 py-4 text-right">
                                        <button
                                            type="button"
                                            onclick="openEditMasterVerifikasiModal({{ Illuminate\Support\Js::from($masterVerifikasi->only(['id', 'nama', 'status'])) }}, this.dataset.updateUrl)"
                                            data-update-url="{{ route('master-verifikasi.update', $masterVerifikasi) }}"
                                            class="rounded-lg px-3 py-2 text-xs font-bold text-blue-700 transition-colors hover:bg-blue-50"
                                        >
                                            Edit
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        <div id="addMasterVerifikasiModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl border border-slate-100 bg-white p-6 shadow-2xl">
                <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Tambah Status Verifikasi</h3>
                        <p class="mt-1 text-xs text-slate-400">Masukkan pilihan status kehadiran baru.</p>
                    </div>
                    <button type="button" onclick="closeAddMasterVerifikasiModal()" class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-500 hover:bg-slate-200" aria-label="Tutup">&times;</button>
                </div>

                <form action="{{ route('master-verifikasi.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_form" value="create">
                    <div>
                        <label for="add_master_verifikasi_nama" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Nama Status</label>
                        <input
                            id="add_master_verifikasi_nama"
                            type="text"
                            name="nama"
                            value="{{ old('_form') === 'create' ? old('nama') : '' }}"
                            maxlength="50"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                    <div>
                        <label for="add_master_verifikasi_status" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Status Data</label>
                        <select
                            id="add_master_verifikasi_status"
                            name="status"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                            <option value="aktif" @selected(old('_form') !== 'create' || old('status') === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(old('_form') === 'create' && old('status') === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button type="button" onclick="closeAddMasterVerifikasiModal()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-500/20 transition-colors hover:bg-blue-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="editMasterVerifikasiModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-3xl border border-slate-100 bg-white p-6 shadow-2xl">
                <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Edit Status Verifikasi</h3>
                        <p class="mt-1 text-xs text-slate-400">Perbarui nama atau status data.</p>
                    </div>
                    <button type="button" onclick="closeEditMasterVerifikasiModal()" class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-500 hover:bg-slate-200" aria-label="Tutup">&times;</button>
                </div>

                <form id="editMasterVerifikasiForm" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit">
                    <input type="hidden" id="edit_master_verifikasi_id" name="master_verifikasi_id">
                    <div>
                        <label for="edit_master_verifikasi_nama" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Nama Status</label>
                        <input
                            id="edit_master_verifikasi_nama"
                            type="text"
                            name="nama"
                            maxlength="50"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                    <div>
                        <label for="edit_master_verifikasi_status" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-700">Status Data</label>
                        <select
                            id="edit_master_verifikasi_status"
                            name="status"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button type="button" onclick="closeEditMasterVerifikasiModal()" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-500/20 transition-colors hover:bg-blue-700">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@if (auth()->user()->isAdmin())
    @push('scripts')
        <script>
            function openAddMasterVerifikasiModal() {
                document.getElementById('addMasterVerifikasiModal').classList.remove('hidden');
                document.getElementById('addMasterVerifikasiModal').classList.add('flex');
            }

            function closeAddMasterVerifikasiModal() {
                document.getElementById('addMasterVerifikasiModal').classList.add('hidden');
                document.getElementById('addMasterVerifikasiModal').classList.remove('flex');
            }

            function openEditMasterVerifikasiModal(item, updateUrl) {
                const form = document.getElementById('editMasterVerifikasiForm');
                form.action = updateUrl;
                document.getElementById('edit_master_verifikasi_id').value = item.id;
                document.getElementById('edit_master_verifikasi_nama').value = item.nama;
                document.getElementById('edit_master_verifikasi_status').value = item.status;
                document.getElementById('editMasterVerifikasiModal').classList.remove('hidden');
                document.getElementById('editMasterVerifikasiModal').classList.add('flex');
            }

            function closeEditMasterVerifikasiModal() {
                document.getElementById('editMasterVerifikasiModal').classList.add('hidden');
                document.getElementById('editMasterVerifikasiModal').classList.remove('flex');
            }

            @if ($errors->any() && old('_form') === 'create')
                openAddMasterVerifikasiModal();
            @elseif ($errors->any() && old('_form') === 'edit')
                openEditMasterVerifikasiModal(
                    {
                        id: {{ Illuminate\Support\Js::from(old('master_verifikasi_id')) }},
                        nama: {{ Illuminate\Support\Js::from(old('nama')) }},
                        status: {{ Illuminate\Support\Js::from(old('status')) }}
                    },
                    {{ Illuminate\Support\Js::from(route('master-verifikasi.update', old('master_verifikasi_id'))) }}
                );
            @endif
        </script>
    @endpush
@endif
