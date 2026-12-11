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
        Schema::create('semesters', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama', 100)->unique();
            $table->string('status', 20)->default('nonaktif');
        });

        DB::table('semesters')->insert([
            'nama' => '2026/2027 Ganjil',
            'status' => 'aktif',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
