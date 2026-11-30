<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PaddyPricesOpeningClosing extends Model
{
    protected $table = 'paddy_price_closing';

    protected $fillable = [
        'state',
        'mandi',
        'crop_year',
        'quality_id',
        'opening',
        'opening_date',
        'closing',
        'closing_date',
        'status',
    ];

    protected $casts = [
        'opening_date' => 'date',
        'closing_date' => 'date',
    ];

    public static function isFilled(?string $value): bool
    {
        return $value !== null && trim((string) $value) !== '';
    }

    public static function findForKey(int $state, int $mandi, int $cropYear, int $qualityId): ?self
    {
        return static::query()
            ->where('state', $state)
            ->where('mandi', $mandi)
            ->where('crop_year', $cropYear)
            ->where('quality_id', $qualityId)
            ->first();
    }

    public static function isClosed(int $state, int $mandi, int $cropYear, int $qualityId): bool
    {
        $row = static::findForKey($state, $mandi, $cropYear, $qualityId);

        return $row !== null && static::isFilled($row->closing);
    }

    protected static function normalizeEntryDate($entryDate): ?string
    {
        if ($entryDate === null || $entryDate === '') {
            return null;
        }

        if ($entryDate instanceof \DateTimeInterface) {
            return Carbon::instance($entryDate)->format('Y-m-d');
        }

        return Carbon::parse((string) $entryDate)->format('Y-m-d');
    }

    /**
     * Upsert opening/closing for state+mandi+crop_year+quality.
     * Empty values do not clear existing ones. Dates stamp when a value is first set
     * (or when the value changes), using the admin price date.
     */
    public static function upsertForKey(
        int $state,
        int $mandi,
        int $cropYear,
        int $qualityId,
        ?string $opening,
        ?string $closing,
        $entryDate = null
    ): void {
        $opening = static::isFilled($opening) ? trim((string) $opening) : '';
        $closing = static::isFilled($closing) ? trim((string) $closing) : '';

        if ($opening === '' && $closing === '') {
            return;
        }

        $date = static::normalizeEntryDate($entryDate);
        $row = static::findForKey($state, $mandi, $cropYear, $qualityId) ?? new static([
            'state' => $state,
            'mandi' => $mandi,
            'crop_year' => $cropYear,
            'quality_id' => $qualityId,
            'status' => 1,
        ]);

        if ($opening !== '') {
            $existingOpening = static::isFilled($row->opening) ? trim((string) $row->opening) : '';
            if ($existingOpening === '' || $existingOpening !== $opening) {
                $row->opening = $opening;
                if ($date !== null) {
                    $row->opening_date = $date;
                }
            }
        }

        if ($closing !== '') {
            $existingClosing = static::isFilled($row->closing) ? trim((string) $row->closing) : '';
            if ($existingClosing === '' || $existingClosing !== $closing) {
                $row->closing = $closing;
                if ($date !== null) {
                    $row->closing_date = $date;
                }
            }
        }

        $row->status = 1;
        $row->save();
    }
}
