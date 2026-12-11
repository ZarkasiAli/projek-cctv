<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('sesi_kelas', 'master_verifikasi_id')) {
            Schema::table('sesi_kelas', function (Blueprint $table): void {
                $table->unsignedInteger('master_verifikasi_id')->nullable()->after('catatan');
                $table->foreign('master_verifikasi_id')
                    ->references('id')
                    ->on('master_verifikasi')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sesi_kelas', 'master_verifikasi_id')) {
            Schema::table('sesi_kelas', function (Blueprint $table): void {
                $table->dropForeign(['master_verifikasi_id']);
                $table->dropColumn('master_verifikasi_id');
            });
        }
    }
};
