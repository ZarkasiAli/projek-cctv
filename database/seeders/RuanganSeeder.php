<?php

namespace Database\Seeders;

use App\Models\Ruangan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RuanganSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = base_path('ruangan.csv');
        if (! file_exists($csvPath)) {
            throw new \RuntimeException('File ruangan.csv tidak ditemukan di root proyek.');
        }

        $rows = array_map('str_getcsv', file($csvPath));
        array_shift($rows);

        $nonKuliahIds = array_merge([36, 37], range(40, 68));
        $now = now();

        foreach ($rows as $row) {
            if (count($row) < 5 || trim((string) $row[0]) === '') {
                continue;
            }

            $id = (int) trim($row[0]);
            $kode = trim((string) $row[1]);
            $nama = trim((string) $row[2]);
            $lokasi = trim((string) $row[3]);
            $streamUrl = trim((string) $row[4]);

            if ($streamUrl !== '') {
                $streamUrl = str_replace('/cctv//hls/', '/cctv/hls/', $streamUrl);
            }

            $kategori = in_array($id, $nonKuliahIds, true)
                ? Ruangan::KATEGORI_NON_KULIAH
                : Ruangan::KATEGORI_KULIAH;

            DB::table('ruangan')->updateOrInsert(
                ['id' => $id],
                [
                    'kode_ruangan' => $kode !== '' ? $kode : null,
                    'kategori' => $kategori,
                    'nama' => $nama,
                    'lokasi' => $lokasi !== '' ? $lokasi : null,
                    'link_stream_cctv' => $streamUrl !== '' ? $streamUrl : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
