<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Semester;
use App\Models\SesiKelas;
use Carbon\Carbon;
use Illuminate\Console\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sesi:generate {--month=}', function () {
    $monthValue = $this->option('month') ?: Carbon::today(config('app.timezone'))->format('Y-m');
    $monthParts = explode('-', $monthValue);

    if (count($monthParts) !== 2 || ! ctype_digit($monthParts[0]) || ! ctype_digit($monthParts[1]) || ! checkdate((int) $monthParts[1], 1, (int) $monthParts[0])) {
        $this->error('Bulan harus menggunakan format YYYY-MM, misalnya 2026-12.');

        return Command::FAILURE;
    }

    $activeSemester = Semester::where('status', 'aktif')->first();

    if (! $activeSemester) {
        $this->error('Belum ada semester aktif.');

        return Command::FAILURE;
    }

    $month = Carbon::createFromFormat('!Y-m', $monthValue, config('app.timezone'));
    $createdCount = SesiKelas::generateForMonth($month, $activeSemester->id);

    $this->info("{$createdCount} sesi baru dibuat untuk {$monthValue} pada semester {$activeSemester->nama}.");

    return Command::SUCCESS;
})->purpose('Generate sesi kelas secara manual untuk satu bulan pada semester aktif');
