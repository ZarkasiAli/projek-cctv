<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\SesiKelas;
use Carbon\Carbon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sesi:generate {--date=}', function () {
    $date = $this->option('date')
        ? Carbon::parse($this->option('date'), config('app.timezone'))
        : Carbon::today(config('app.timezone'));
    $createdCount = SesiKelas::generateForDate($date);

    $this->info("{$createdCount} sesi baru dibuat untuk {$date->toDateString()}.");
})->purpose('Generate sesi kelas dari jadwal untuk tanggal tertentu');

Schedule::command('sesi:generate')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
