<?php

namespace App\Exports;

use App\Models\Semester;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet as AfterSheetEvent;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class JadwalTemplateExport implements FromArray, WithColumnFormatting, WithCustomStartCell, WithEvents, WithHeadings
{
    public const HEADINGS = [
        'id_semester' => 'ID Semester',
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

    public function __construct(private Semester $semester)
    {
    }

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return array_values(self::HEADINGS);
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function columnFormats(): array
    {
        return array_fill_keys(range('A', 'K'), NumberFormat::FORMAT_TEXT);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheetEvent::class => function (AfterSheetEvent $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->setCellValue('A1', 'Semester Aktif');
                $sheet->setCellValue('B1', $this->semester->id);
                $sheet->setCellValue('C1', $this->semester->nama);
                $sheet->mergeCells('A2:K2');
                $sheet->setCellValue(
                    'A2',
                    'Kolom ID Semester sudah diisi dengan semester aktif. Isi data mulai baris 5; jangan mengubah ID semester.'
                );
                $sheet->getStyle('A1:C1')->getFont()->setBold(true);
                $sheet->getStyle('A2:K2')->getFont()->setItalic(true);

                for ($row = 5; $row <= 504; $row++) {
                    $sheet->setCellValue("A{$row}", $this->semester->id);
                }

                $sheet->getColumnDimension('A')->setWidth(14);
                foreach (range('B', 'K') as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
            },
        ];
    }
}
