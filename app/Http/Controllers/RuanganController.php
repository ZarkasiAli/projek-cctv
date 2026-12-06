<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use Illuminate\Http\Request;

class RuanganController extends Controller
{
    public function index(Request $request)
    {
        $selectedKategori = $request->input('kategori', Ruangan::KATEGORI_KULIAH);
        if (! in_array($selectedKategori, [Ruangan::KATEGORI_KULIAH, Ruangan::KATEGORI_NON_KULIAH, 'all'], true)) {
            $selectedKategori = Ruangan::KATEGORI_KULIAH;
        }

        $kuliahCount = Ruangan::kuliah()->count();
        $nonKuliahCount = Ruangan::nonKuliah()->count();
        $allCount = $kuliahCount + $nonKuliahCount;

        $query = Ruangan::withCount('jadwal');

        if ($selectedKategori !== 'all') {
            $query->where('kategori', $selectedKategori);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode_ruangan', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('lantai') && $request->lantai !== 'all') {
            $lantai = $request->lantai;
            $query->where(function ($q) use ($lantai) {
                $q->where('lokasi', $lantai)
                  ->orWhere('lokasi', 'like', "%{$lantai}%");
            });
        }

        $ruangan = $query->orderBy('id', 'asc')->paginate(10)->withQueryString();
        $totalRuangan = $selectedKategori === 'all'
            ? $allCount
            : ($selectedKategori === Ruangan::KATEGORI_NON_KULIAH ? $nonKuliahCount : $kuliahCount);

        // Get sorted unique list of floors for active category
        $floorQuery = Ruangan::whereNotNull('lokasi')->where('lokasi', '!=', '');
        if ($selectedKategori !== 'all') {
            $floorQuery->where('kategori', $selectedKategori);
        }

        $daftarLantai = $floorQuery
            ->pluck('lokasi')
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

        return view('ruangan.index', compact(
            'ruangan',
            'totalRuangan',
            'daftarLantai',
            'selectedKategori',
            'kuliahCount',
            'nonKuliahCount',
            'allCount'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:50',
            'kode_ruangan' => 'nullable|string|max:20|unique:ruangan,kode_ruangan',
            'kategori' => 'nullable|in:kuliah,non_kuliah',
            'lokasi' => 'nullable|string|max:100',
            'link_stream_cctv' => 'nullable|string|max:255',
        ]);

        $validated['kategori'] = $validated['kategori'] ?? Ruangan::KATEGORI_KULIAH;

        if (empty($validated['kode_ruangan'])) {
            $nextId = (Ruangan::max('id') ?? 0) + 1;
            $validated['kode_ruangan'] = 'R' . str_pad($nextId, 2, '0', STR_PAD_LEFT);
        }

        $ruangan = Ruangan::create($validated);

        return redirect()
            ->route('ruangan.index', ['kategori' => $ruangan->kategori])
            ->with('success', 'Ruangan berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $ruangan = Ruangan::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:50',
            'kode_ruangan' => 'nullable|string|max:20|unique:ruangan,kode_ruangan,' . $id,
            'kategori' => 'nullable|in:kuliah,non_kuliah',
            'lokasi' => 'nullable|string|max:100',
            'link_stream_cctv' => 'nullable|string|max:255',
        ]);

        $validated['kategori'] = $validated['kategori'] ?? $ruangan->kategori ?? Ruangan::KATEGORI_KULIAH;

        if ($validated['kategori'] === Ruangan::KATEGORI_NON_KULIAH && $ruangan->jadwal()->count() > 0) {
            return back()->withErrors([
                'kategori' => "Ruangan '{$ruangan->nama}' tidak dapat diubah menjadi Non-Kuliah karena masih memiliki {$ruangan->jadwal()->count()} jadwal kuliah.",
            ]);
        }

        $ruangan->update($validated);

        return redirect()
            ->route('ruangan.index', ['kategori' => $ruangan->kategori])
            ->with('success', 'Data ruangan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $ruangan = Ruangan::findOrFail($id);

        if ($ruangan->jadwal()->count() > 0) {
            return back()->withErrors([
                'delete_error' => "Ruangan '{$ruangan->nama}' tidak dapat dihapus karena masih digunakan dalam {$ruangan->jadwal()->count()} jadwal kuliah.",
            ]);
        }

        $kategori = $ruangan->kategori ?? Ruangan::KATEGORI_KULIAH;
        $ruangan->delete();

        return redirect()
            ->route('ruangan.index', ['kategori' => $kategori])
            ->with('success', 'Ruangan berhasil dihapus!');
    }
}
