<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PaddyPricesOpeningClosing extends Model
{
    public const TIMEZONE = 'Asia/Kolkata';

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
        'opening_date' => 'datetime',
        'closing_date' => 'datetime',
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

    /**
     * Format stored datetime as IST wall-clock for admin display/API.
     */
    public static function formatIst(?\DateTimeInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Carbon::instance($value)
            ->timezone(self::TIMEZONE)
            ->format('Y-m-d H:i:s').' IST';
    }

    /**
     * Current IST timestamp string for MySQL DATETIME (no UTC shift).
     */
    public static function nowIst(): string
    {
        return Carbon::now(self::TIMEZONE)->format('Y-m-d H:i:s');
    }

    /**
     * Upsert opening/closing for state+mandi+crop_year+quality.
     * Empty values do not clear existing ones. Datetimes stamp in IST when a
     * value is first set (or when the value changes).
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

        // Stamp with actual save time in IST (includes clock time).
        $stamp = static::nowIst();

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
                $row->opening_date = $stamp;
            }
        }

        if ($closing !== '') {
            $existingClosing = static::isFilled($row->closing) ? trim((string) $row->closing) : '';
            if ($existingClosing === '' || $existingClosing !== $closing) {
                $row->closing = $closing;
                $row->closing_date = $stamp;
            }
        }

        $row->status = 1;
        $row->save();
    }
}
