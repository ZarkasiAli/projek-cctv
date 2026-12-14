<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    private function ensureSuperAdmin(): void
    {
        if (! Auth::check()) {
            abort(redirect()->route('login')->withErrors([
                'auth_error' => 'Silakan login terlebih dahulu sebagai Super Admin untuk mengakses kelola user.',
            ]));
        }

        if (! Auth::user()->isSuperAdmin()) {
            abort(403, 'Akses ditolak. Fitur Kelola User hanya dapat diakses oleh role Super Admin.');
        }
    }

    public function index()
    {
        $this->ensureSuperAdmin();

        $users = User::orderBy('nama')->get();

        return view('users.index', compact('users'));
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->ensureSuperAdmin();

        if ($user->id === Auth::id()) {
            return back()->withErrors([
                'status_error' => 'Anda tidak dapat mengubah status akun yang sedang digunakan.',
            ]);
        }

        if (
            $user->status_aktif
            && $user->isSuperAdmin()
            && User::whereIn('role', ['superadmin', 'super admin', 'super_admin'])
                ->where('status_aktif', true)
                ->count() <= 1
        ) {
            return back()->withErrors([
                'status_error' => 'Minimal harus ada satu akun Super Admin yang aktif.',
            ]);
        }

        $user->status_aktif = ! $user->status_aktif;
        $user->save();

        return redirect()->route('users.index');
    }

    public function store(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:superadmin,admin,manajemen',
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
        ]);
        $user->sendEmailVerificationNotification();

        return redirect()->route('users.index')->with('success', 'User baru berhasil ditambahkan. Tautan verifikasi dikirim ke email.');
    }

    public function update(Request $request, User $user)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'role' => 'required|in:superadmin,admin,manajemen',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $emailChanged = $user->email !== $validated['email'];

        $user->fill([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        $this->ensureSuperAdmin();

        if ($user->id === Auth::id()) {
            return back()->withErrors([
                'delete_error' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        if ($user->isSuperAdmin() && User::where('role', 'superadmin')->count() <= 1) {
            return back()->withErrors([
                'delete_error' => 'Minimal harus ada satu akun Super Admin.',
            ]);
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }
}
