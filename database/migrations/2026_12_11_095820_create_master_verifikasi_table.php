<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_verifikasi', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama', 50)->unique();
            $table->string('status', 20)->default('aktif');
        });

        DB::table('master_verifikasi')->insert([
            ['nama' => 'Hadir', 'status' => 'aktif'],
            ['nama' => 'Alpha', 'status' => 'aktif'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_verifikasi');
    }
};
