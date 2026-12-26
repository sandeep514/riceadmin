<?php

namespace App\Export;

use App\QualityMaster;
use App\USD_prices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CalculatorExport implements FromQuery, WithMapping, WithHeadings, WithStyles, ShouldAutoSize
{
    /** @var list<int>|null null = no packing filter; [] = force empty result */
    private ?array $packingIds = null;

    /**
     * @param  int|list<int>|null  $packing  Single master id, list of ids, or null (no packing filter)
     */
    public function __construct(
        private ?string $from = null,
        private ?string $to = null,
        int|array|null $packing = null,
        private ?string $type = null,
        private bool $ignoreZeroFob = true,
        private bool $friendlyHeadings = false
    ) {
        if (is_int($packing)) {
            $this->packingIds = [$packing];
        } elseif (is_array($packing)) {
            $this->packingIds = array_values(array_unique(array_map('intval', $packing)));
        } else {
            $this->packingIds = null;
        }
    }

    public function query(): Builder
    {
        $qualityIds = QualityMaster::query()
            ->when($this->type, function ($q) {
                $q->whereRaw('LOWER(TRIM(quality_type)) = ?', [strtolower(trim((string) $this->type))]);
            })
            ->pluck('id');

        $candidates = USD_prices::query()
            ->whereIn('rice', $qualityIds)
            ->when($this->from, fn ($q) => $q->where('created_at', '>=', $this->from.' 00:00:00'))
            ->when($this->to, fn ($q) => $q->where('created_at', '<', date('Y-m-d', strtotime($this->to.' +1 day')).' 00:00:00'));

        if ($this->packingIds !== null) {
            if ($this->packingIds === []) {
                $candidates->whereRaw('1 = 0');
            } else {
                $candidates->whereIn('usd_defaultMaster_id', $this->packingIds);
            }
        }

        if ($this->ignoreZeroFob) {
            // Drop null / blank / zero FOB and rice-min rows entirely.
            $candidates->whereNotNull('fobmin')
                ->whereRaw('TRIM(fobmin) <> ""')
                ->whereRaw($this->positiveNumericSql('fobmin'))
                ->whereNotNull('ricemin')
                ->whereRaw('TRIM(ricemin) <> ""')
                ->whereRaw($this->positiveNumericSql('ricemin'));
        }

        // One row per calendar day × quality × packing (bag size/type via master id).
        // Earlier same-day saves for that combo are superseded duplicates.
        $lastOfDayIds = (clone $candidates)
            ->selectRaw('MAX(id) as id')
            ->groupBy(DB::raw('DATE(created_at)'), 'rice', 'usd_defaultMaster_id');

        return USD_prices::query()
            ->with(['getRiceQuality', 'getUSDDefaultMaster'])
            ->join('quality_master', 'quality_master.id', '=', 'USD_prices.rice')
            ->whereIn('USD_prices.id', $lastOfDayIds)
            // Basmati block first, then non-basmati (and any other type last).
            ->orderByRaw("CASE WHEN LOWER(TRIM(quality_master.quality_type)) = 'basmati' THEN 0 WHEN LOWER(TRIM(quality_master.quality_type)) IN ('non-basmati', 'non basmati', 'nonbasmati') THEN 1 ELSE 2 END")
            ->orderBy('USD_prices.created_at', 'DESC')
            ->orderBy('USD_prices.rice')
            ->orderBy('USD_prices.usd_defaultMaster_id')
            ->select('USD_prices.*');
    }

    public function headings(): array
    {
        if ($this->friendlyHeadings) {
            return [
                'Date',
                'Quality',
                'Rice Type',
                'Packing',
                'Packing Name',
                'FOB Min ($)',
                'FOB Max ($)',
            ];
        }

        return [
            'price_date',
            'rice_name',
            'rice_type',
            'packing',
            'packing_name',
            'fobmin',
            'fobmax',
        ];
    }

    public function map($item): array
    {
        $quality = optional($item->getRiceQuality);
        $packing = optional($item->getUSDDefaultMaster);

        return [
            $item->created_at ? $item->created_at->format('Y-m-d') : '',
            trim(($quality->quality ?? '').' '.($quality->quality_name ?? '')),
            $quality->quality_type ?? '',
            $packing->bag_size ?? '',
            $packing->bag_type ?? '',
            $this->blankZeroOrNull($item->fobmin),
            $this->blankZeroOrNull($item->fobmax),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        if ($this->friendlyHeadings) {
            return [
                1 => [
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
                    'alignment' => ['horizontal' => 'center'],
                ],
            ];
        }

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    /**
     * SQL fragment: column is a positive number (not null, not blank, not zero).
     */
    private function positiveNumericSql(string $column): string
    {
        return 'CAST(NULLIF(TRIM('.$column.'), "") AS DECIMAL(12,2)) > 0';
    }

    /**
     * Excel cells: hide null / empty / numeric-zero values.
     */
    private function blankZeroOrNull(mixed $value): string|int|float
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || ! is_numeric($trimmed)) {
                return $trimmed === '' ? '' : $value;
            }
            $value = $trimmed;
        }

        if (is_numeric($value) && (float) $value == 0.0) {
            return '';
        }

        return $value;
    }
}
