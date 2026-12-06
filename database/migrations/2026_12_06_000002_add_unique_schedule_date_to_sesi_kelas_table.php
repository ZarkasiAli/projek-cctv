<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_kelas', function (Blueprint $table): void {
            $table->unique(['jadwal_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::table('sesi_kelas', function (Blueprint $table): void {
            $table->dropUnique('sesi_kelas_jadwal_id_tanggal_unique');
        });
    }
};
