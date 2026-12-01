<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;

class LivePriceQualityStatus extends Model
{
    public const STATUS_OPEN = 1;
    public const STATUS_HOLD = 3;

    public const STATUS_LABELS = [
        self::STATUS_OPEN => 'open',
        self::STATUS_HOLD => 'hold',
    ];

    protected $table = 'live_price_quality_status';

    protected $fillable = [
        'name',
        'form',
        'state',
        'status',
        'message',
    ];

    public static function labelFor(int $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'open';
    }

    public static function isHold(int $status): bool
    {
        return $status === self::STATUS_HOLD;
    }

    public static function tupleKey(int $name, int $form, string $state): string
    {
        return $name.'|'.$form.'|'.$state;
    }

    /**
     * Map of "name|form|state" => status code for a rice name (all states) or one state.
     *
     * @return array<string, int>
     */
    public static function statusMapForName(int $nameId, ?string $state = null): array
    {
        $query = static::query()->where('name', $nameId);
        if ($state !== null && $state !== '') {
            $query->where('state', $state);
        }

        $map = [];
        foreach ($query->get(['name', 'form', 'state', 'status']) as $row) {
            $map[self::tupleKey((int) $row->name, (int) $row->form, (string) $row->state)] = (int) $row->status;
        }

        return $map;
    }

    /**
     * Held keys for a state (and optional crop filter N/A). Used by price APIs.
     *
     * @return array<string, true> keys "name|form"
     */
    public static function heldNameFormKeysForState(string $state): array
    {
        $keys = [];
        $rows = static::query()
            ->where('state', $state)
            ->where('status', self::STATUS_HOLD)
            ->get(['name', 'form']);

        foreach ($rows as $row) {
            $keys[(int) $row->name.'|'.(int) $row->form] = true;
        }

        return $keys;
    }

    /**
     * Status for one quality row; defaults to open when no row exists.
     */
    public static function statusFor(int $name, int $form, string $state): int
    {
        $row = static::query()
            ->where('name', $name)
            ->where('form', $form)
            ->where('state', $state)
            ->first();

        return $row ? (int) $row->status : self::STATUS_OPEN;
    }

    public static function upsertStatus(int $name, int $form, string $state, int $status, ?string $message = null): self
    {
        $row = static::query()->firstOrNew([
            'name' => $name,
            'form' => $form,
            'state' => $state,
        ]);
        $row->status = $status;
        $row->message = $message;
        $row->save();

        return $row;
    }

    /**
     * Attach quality_status fields onto live price models/collections.
     *
     * @param  Collection|Enumerable|iterable  $rows
     */
    public static function attachToPriceRows($rows, string $state): void
    {
        $rows = $rows instanceof Enumerable ? $rows : collect($rows);
        if ($rows->isEmpty()) {
            return;
        }

        $statusByNameForm = [];
        $all = static::query()->where('state', $state)->get(['name', 'form', 'status']);
        foreach ($all as $row) {
            $statusByNameForm[(int) $row->name.'|'.(int) $row->form] = (int) $row->status;
        }

        foreach ($rows as $row) {
            if (! is_object($row)) {
                continue;
            }
            $key = (int) ($row->name ?? 0).'|'.(int) ($row->form ?? 0);
            $status = $statusByNameForm[$key] ?? self::STATUS_OPEN;
            if (method_exists($row, 'setAttribute')) {
                $row->setAttribute('quality_status', $status);
                $row->setAttribute('quality_status_label', self::labelFor($status));
                $row->setAttribute('is_on_hold', self::isHold($status));
            } else {
                $row->quality_status = $status;
                $row->quality_status_label = self::labelFor($status);
                $row->is_on_hold = self::isHold($status);
            }
        }
    }
}
