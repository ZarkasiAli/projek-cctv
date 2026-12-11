<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    public $timestamps = false;

    protected $table = 'semesters';

    protected $fillable = [
        'nama',
        'status',
    ];

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'semester_id');
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }
}
