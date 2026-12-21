<?php

namespace App\Http\Controllers;

use App\Models\MasterVerifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterVerifikasiController extends Controller
{
    public function index()
    {
        $masterVerifikasiList = MasterVerifikasi::orderBy('id')->get();

        return view('master_verifikasi.index', compact('masterVerifikasiList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('master_verifikasi', 'nama')],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        MasterVerifikasi::create($validated);

        return redirect()
            ->route('master-verifikasi.index')
            ->with('success', 'Status verifikasi berhasil ditambahkan.');
    }

    public function update(Request $request, MasterVerifikasi $masterVerifikasi): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:50',
                Rule::unique('master_verifikasi', 'nama')->ignore($masterVerifikasi),
            ],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $masterVerifikasi->update($validated);

        return redirect()
            ->route('master-verifikasi.index')
            ->with('success', 'Status verifikasi berhasil diperbarui.');
    }
}
