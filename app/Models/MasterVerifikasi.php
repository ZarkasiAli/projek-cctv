<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterVerifikasi extends Model
{
    public $timestamps = false;

    protected $table = 'master_verifikasi';

    protected $fillable = [
        'nama',
        'status',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function sesiKelas(): HasMany
    {
        return $this->hasMany(SesiKelas::class, 'master_verifikasi_id');
    }
}
