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
        if (! Schema::hasColumn('sesi_kelas', 'catatan')) {
            Schema::table('sesi_kelas', function (Blueprint $table): void {
                $table->text('catatan')->nullable()->after('status_verifikasi');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sesi_kelas', 'catatan')) {
            Schema::table('sesi_kelas', function (Blueprint $table): void {
                $table->dropColumn('catatan');
            });
        }
    }
};
