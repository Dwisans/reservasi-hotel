<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/**
 * Ekspor laporan ke .xlsx (PRD-Backend.md §8).
 * Baris dibentuk ReportController agar isi Excel & PDF identik.
 */
class ReportExport implements FromArray, ShouldAutoSize
{
    /** @param array<int, array<int, string|float|int|null>> $rows */
    public function __construct(private array $rows) {}

    public function array(): array
    {
        return $this->rows;
    }
}
