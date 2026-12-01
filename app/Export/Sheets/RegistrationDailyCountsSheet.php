<?php

namespace App\Export\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RegistrationDailyCountsSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'Last 30 Days Counts';
    }

    public function headings(): array
    {
        return [
            'Date (IST)',
            'Registered Users',
        ];
    }

    public function collection()
    {
        return $this->rows->values()->map(fn ($row) => [
            $row['date'],
            $row['count'],
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
