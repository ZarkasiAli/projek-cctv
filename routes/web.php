<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CctvController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\MasterVerifikasiController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\SesiKelasController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Login Google SSO
Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/register', [GoogleController::class, 'redirectToGoogleRegistration'])->name('google.register');
Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('dashboard')->with('success', 'Email berhasil diverifikasi.');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return redirect()->route('dashboard');
    }

    $request->user()->sendEmailVerificationNotification();

    return back()->with('status', 'verification-link-sent');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Main Application Routes
Route::middleware(['web', 'auth', EnsureActiveUser::class, 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/dashboard-status', [DashboardController::class, 'liveStatus'])->name('dashboard.api');

    // Manajemen Ruangan & CCTV
    Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.index');

    // Master Dosen
    Route::get('/dosen', [DosenController::class, 'index'])->name('dosen.index');

    // Master Mata Kuliah
    Route::get('/mata-kuliah', [MataKuliahController::class, 'index'])->name('mata-kuliah.index');
    Route::get('/jadwal/template/{format}', [JadwalController::class, 'downloadTemplate'])
        ->where('format', 'xlsx')
        ->name('jadwal.template');

    // Input Jadwal Kuliah
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
    Route::post('/jadwal/filter', [JadwalController::class, 'index'])->name('jadwal.filter');

    // Master Verifikasi
    Route::get('/master-verifikasi', [MasterVerifikasiController::class, 'index'])->name('master-verifikasi.index');
    Route::get('/master-semester', [SemesterController::class, 'index'])->name('semester.index');

    // Generate Sesi Kelas
    Route::get('/generate-sesi', [SesiKelasController::class, 'index'])->name('sesi.index');

    // Monitoring CCTV
    Route::get('/cctv', [CctvController::class, 'index'])->name('cctv.index');

    Route::middleware(AdminMiddleware::class)->group(function (): void {
        Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
        Route::put('/ruangan/{id}', [RuanganController::class, 'update'])->name('ruangan.update');
        Route::delete('/ruangan/{id}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');

        Route::post('/dosen', [DosenController::class, 'store'])->name('dosen.store');
        Route::put('/dosen/{id}', [DosenController::class, 'update'])->name('dosen.update');
        Route::patch('/dosen/{id}/toggle-status', [DosenController::class, 'toggleStatus'])->name('dosen.toggle');
        Route::delete('/dosen/{id}', [DosenController::class, 'destroy'])->name('dosen.destroy');

        Route::post('/mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
        Route::put('/mata-kuliah/{id}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
        Route::delete('/mata-kuliah/{id}', [MataKuliahController::class, 'destroy'])->name('mata-kuliah.destroy');

        Route::post('/master-verifikasi', [MasterVerifikasiController::class, 'store'])
            ->name('master-verifikasi.store');
        Route::put('/master-verifikasi/{masterVerifikasi}', [MasterVerifikasiController::class, 'update'])
            ->name('master-verifikasi.update');

        Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
        Route::post('/jadwal/import', [JadwalController::class, 'importSpreadsheet'])
            ->name('jadwal.import');
        Route::put('/jadwal/{id}', [JadwalController::class, 'update'])->name('jadwal.update');
        Route::delete('/jadwal/bulk-delete-selected', [JadwalController::class, 'bulkDestroySelected'])
            ->name('jadwal.bulk-destroy-selected');
        Route::delete('/jadwal/bulk-delete-filtered', [JadwalController::class, 'bulkDestroyFiltered'])
            ->name('jadwal.bulk-destroy-filtered');
        Route::delete('/jadwal/{id}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');

        Route::post('/master-semester', [SemesterController::class, 'store'])->name('semester.store');
        Route::patch('/master-semester/{semester}/deactivate', [SemesterController::class, 'deactivate'])->name('semester.deactivate');
        Route::patch('/master-semester/{semester}/activate', [SemesterController::class, 'activate'])->name('semester.activate');

        Route::post('/generate-sesi', [SesiKelasController::class, 'generate'])->name('sesi.generate');
    });

    Route::post('/cctv/verifikasi', [CctvController::class, 'verifikasi'])->name('cctv.verifikasi');

    // User Management (Khusus Super Admin)
    Route::middleware(['superadmin'])->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // Report
    Route::get('/report', [ReportController::class, 'index'])->name('report.index');
    Route::get('/report/export', [ReportController::class, 'export'])->name('report.export');
});
