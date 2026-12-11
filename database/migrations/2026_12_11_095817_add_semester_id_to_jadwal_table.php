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
        if (! Schema::hasColumn('jadwal', 'semester_id')) {
            Schema::table('jadwal', function (Blueprint $table): void {
                $table->unsignedInteger('semester_id')->nullable()->after('ruangan_id');
            });

            DB::table('jadwal')
                ->whereNull('semester_id')
                ->update([
                    'semester_id' => DB::table('semesters')
                        ->where('nama', '2026/2027 Ganjil')
                        ->value('id'),
                ]);

            Schema::table('jadwal', function (Blueprint $table): void {
                $table->unsignedInteger('semester_id')->nullable(false)->change();
                $table->foreign('semester_id')
                    ->references('id')
                    ->on('semesters')
                    ->restrictOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('jadwal', 'semester_id')) {
            Schema::table('jadwal', function (Blueprint $table): void {
                $table->dropForeign(['semester_id']);
                $table->dropColumn('semester_id');
            });
        }
    }
};
