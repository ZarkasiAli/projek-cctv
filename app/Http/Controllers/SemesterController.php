<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SemesterController extends Controller
{
    public function index()
    {
        $semesters = Semester::withCount('jadwal')
            ->orderByDesc('id')
            ->get();
        $activeSemester = Semester::where('status', 'aktif')->first();

        return view('semester.index', compact('semesters', 'activeSemester'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:semesters,nama'],
        ]);

        $activeSemester = DB::transaction(function () use ($validated): ?Semester {
            Semester::query()->lockForUpdate()->get();
            $currentActive = Semester::where('status', 'aktif')->first();

            if ($currentActive) {
                return $currentActive;
            }

            Semester::create([
                'nama' => $validated['nama'],
                'status' => 'aktif',
            ]);

            return null;
        });

        if ($activeSemester) {
            return back()
                ->withInput()
                ->with('active_semester_warning', [
                    'id' => $activeSemester->id,
                    'nama' => $activeSemester->nama,
                ]);
        }

        return redirect()
            ->route('semester.index')
            ->with('success', 'Semester baru berhasil dibuat dan diaktifkan.');
    }

    public function deactivate(Semester $semester): RedirectResponse
    {
        if (! $semester->isAktif()) {
            return back()->with('success', "Semester {$semester->nama} sudah nonaktif.");
        }

        $semester->update(['status' => 'nonaktif']);

        return redirect()
            ->route('semester.index')
            ->with('success', "Semester {$semester->nama} dinonaktifkan. Data jadwal dan riwayat tetap tersimpan.");
    }

    public function activate(Semester $semester): RedirectResponse
    {
        $activeSemester = DB::transaction(function () use ($semester): ?Semester {
            Semester::query()->lockForUpdate()->get();
            $currentActive = Semester::where('status', 'aktif')->first();

            if ($currentActive && $currentActive->is($semester)) {
                return null;
            }

            if ($currentActive) {
                return $currentActive;
            }

            $semester->update(['status' => 'aktif']);

            return null;
        });

        if ($activeSemester) {
            return back()->with('active_semester_warning', [
                'id' => $activeSemester->id,
                'nama' => $activeSemester->nama,
            ]);
        }

        return redirect()
            ->route('semester.index')
            ->with('success', "Semester {$semester->nama} berhasil diaktifkan.");
    }
}
