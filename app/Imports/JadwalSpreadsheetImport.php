<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class JadwalSpreadsheetImport implements ToCollection, WithHeadingRow
{
    /**
     * @var Collection<int, Collection<string, mixed>>
     */
    public Collection $rows;

    private bool $hasImportedSheet = false;

    public function __construct()
    {
        $this->rows = collect();
    }

    public function collection(Collection $rows): void
    {
        if (! $this->hasImportedSheet) {
            $this->rows = $rows;
            $this->hasImportedSheet = true;
        }
    }

    public function headingRow(): int
    {
        return 4;
    }
}
