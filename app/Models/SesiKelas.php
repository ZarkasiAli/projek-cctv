<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SesiKelas extends Model
{
    use HasFactory;

    private const INDONESIAN_DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    protected $table = 'sesi_kelas';

    protected $fillable = [
        'jadwal_id',
        'tanggal',
        'status_verifikasi',
        'catatan',
        'master_verifikasi_id',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public static function getIndonesianDayName(Carbon $date): string
    {
        return self::INDONESIAN_DAYS[$date->dayOfWeek];
    }

    public static function generateForDate(Carbon $date, ?int $semesterId = null): int
    {
        $createdCount = 0;
        $dateAtMidnight = $date->copy()->startOfDay();
        $dayName = self::getIndonesianDayName($date);
        $jadwalQuery = Jadwal::where('hari', $dayName);

        if ($semesterId !== null) {
            $jadwalQuery->where('semester_id', $semesterId);
        }

        foreach ($jadwalQuery->get() as $jadwal) {
            $sesi = self::firstOrCreate(
                [
                    'jadwal_id' => $jadwal->id,
                    'tanggal' => $dateAtMidnight,
                ],
                ['status_verifikasi' => 'belum'],
            );

            if ($sesi->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    public static function generateForMonth(Carbon $month, int $semesterId): int
    {
        $createdCount = 0;
        $date = $month->copy()->startOfMonth();
        $lastDate = $month->copy()->endOfMonth();

        while ($date->lte($lastDate)) {
            $createdCount += self::generateForDate($date, $semesterId);
            $date->addDay();
        }

        return $createdCount;
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function masterVerifikasi()
    {
        return $this->belongsTo(MasterVerifikasi::class, 'master_verifikasi_id');
    }
}

