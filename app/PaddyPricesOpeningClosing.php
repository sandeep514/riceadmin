<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PaddyPricesOpeningClosing extends Model
{
    protected $table = 'paddy_price_closing';

    protected $fillable = [
        'state',
        'mandi',
        'crop_year',
        'quality_id',
        'opening',
        'closing',
        'status',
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
     * Upsert opening/closing for state+mandi+crop_year+quality.
     * Empty closing in the payload does not clear an existing closing.
     */
    public static function upsertForKey(
        int $state,
        int $mandi,
        int $cropYear,
        int $qualityId,
        ?string $opening,
        ?string $closing
    ): void {
        $opening = static::isFilled($opening) ? trim((string) $opening) : '';
        $closing = static::isFilled($closing) ? trim((string) $closing) : '';

        if ($opening === '' && $closing === '') {
            return;
        }

        static::upsert(
            [
                [
                    'state' => $state,
                    'mandi' => $mandi,
                    'crop_year' => $cropYear,
                    'quality_id' => $qualityId,
                    'opening' => $opening !== '' ? $opening : null,
                    'closing' => $closing !== '' ? $closing : null,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ],
            ['state', 'mandi', 'crop_year', 'quality_id'],
            [
                'opening' => DB::raw("
                    COALESCE(
                        NULLIF(VALUES(opening), ''),
                        opening
                    )
                "),
                'closing' => DB::raw("
                    COALESCE(
                        NULLIF(VALUES(closing), ''),
                        closing
                    )
                "),
                'updated_at' => now(),
            ]
        );
    }
}
