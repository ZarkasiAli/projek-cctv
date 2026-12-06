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
        Schema::table('ruangan', function (Blueprint $table): void {
            if (! Schema::hasColumn('ruangan', 'kategori')) {
                $table->string('kategori', 20)->default('kuliah')->after('kode_ruangan');
            }

            $table->string('link_stream_cctv', 255)->nullable()->change();
        });

        // 1. Remove old local dummy rooms (ID 1-3) and their dummy schedules/sessions if present
        $dummyIds = DB::table('ruangan')
            ->whereIn('id', [1, 2, 3])
            ->whereIn('nama', ['Lab RPL 1', 'Lab RPL 2', 'Ruang 301'])
            ->pluck('id')
            ->all();

        if (! empty($dummyIds)) {
            $dummyJadwalIds = DB::table('jadwal')
                ->whereIn('ruangan_id', $dummyIds)
                ->pluck('id')
                ->all();

            if (! empty($dummyJadwalIds)) {
                DB::table('sesi_kelas')->whereIn('jadwal_id', $dummyJadwalIds)->delete();
                DB::table('jadwal')->whereIn('id', $dummyJadwalIds)->delete();
            }

            DB::table('ruangan')->whereIn('id', $dummyIds)->delete();
        }

        // 2. Restore leading zeros on kode_ruangan to match ruangan.csv
        $kodeById = [
            4 => '0501', 5 => '0502', 6 => '0503', 7 => '0504', 8 => '0505',
            9 => '0506', 10 => '0507', 11 => '0508', 12 => '0615', 13 => '0617',
            14 => '0619', 15 => '0616', 16 => '0618', 17 => '0701', 18 => '0702',
            19 => '0703', 20 => '0704', 21 => '0705', 22 => '0706', 23 => '0708',
            24 => '0714', 25 => '0707', 26 => '0713', 27 => '0715', 28 => '0717',
            29 => '0720', 30 => '0716', 31 => '0718', 32 => '0719', 33 => '0813',
            34 => '0814', 35 => '0806', 40 => '0201', 41 => '0500', 42 => '0510',
            43 => '0600', 44 => '0601', 45 => '0602', 46 => '0603', 47 => '0604',
            48 => '0605', 49 => '0606', 50 => '0607', 51 => '0608', 52 => '0610',
            53 => '0613', 54 => '0614', 55 => '0620', 56 => '0700', 57 => '0710',
            58 => '0712', 59 => '0800', 60 => '0801', 61 => '0802', 62 => '0803',
            63 => '0804', 64 => '0805', 65 => '0807', 66 => '0808', 67 => '0810',
            68 => '0812',
        ];

        foreach ($kodeById as $id => $paddedCode) {
            $unpadded = ltrim($paddedCode, '0');
            DB::table('ruangan')
                ->where('id', $id)
                ->where(function ($q) use ($unpadded): void {
                    $q->where('kode_ruangan', $unpadded)
                        ->orWhereNull('kode_ruangan')
                        ->orWhere('kode_ruangan', '');
                })
                ->update(['kode_ruangan' => $paddedCode]);
        }

        // 3. Separate non-lecture rooms (non_kuliah) from lecture rooms (kuliah)
        $nonKuliahIds = array_merge([36, 37], range(40, 68));
        DB::table('ruangan')
            ->whereIn('id', $nonKuliahIds)
            ->whereNotExists(function ($q): void {
                $q->select(DB::raw(1))
                    ->from('jadwal')
                    ->whereColumn('jadwal.ruangan_id', 'ruangan.id');
            })
            ->update(['kategori' => 'non_kuliah']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ruangan', function (Blueprint $table): void {
            if (Schema::hasColumn('ruangan', 'kategori')) {
                $table->dropColumn('kategori');
            }
        });
    }
};
