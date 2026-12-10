<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class JadwalTemplateExport implements FromArray, WithColumnFormatting, WithHeadings
{
    public const HEADINGS = [
        'kode_mata_kuliah' => 'Kode Mata Kuliah',
        'kode_dosen' => 'Kode Dosen',
        'kode_ruangan' => 'Kode Ruangan',
        'hari' => 'Hari',
        'jam_ke_mulai' => 'Jam Ke Mulai',
        'jam_ke_selesai' => 'Jam Ke Selesai',
        'jam_mulai' => 'Jam Mulai',
        'jam_selesai' => 'Jam Selesai',
        'program_studi' => 'Program Studi',
        'kelas' => 'Kelas',
    ];

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return array_values(self::HEADINGS);
    }

    public function columnFormats(): array
    {
        return array_fill_keys(range('A', 'J'), NumberFormat::FORMAT_TEXT);
    }
}
