<?php

namespace App\Support;

use Carbon\Carbon;

class DataTableValue
{
    public static function humans($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        try {
            return Carbon::parse($value)->diffForHumans();
        } catch (\Throwable $e) {
            return '-';
        }
    }

    public static function date($value, string $format = 'd-m-Y'): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->format($format);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function related($model, string $path, $fallback = ''): string
    {
        $value = data_get($model, $path);

        if ($value === null || $value === '') {
            return (string) $fallback;
        }

        return (string) $value;
    }

    public static function qualityLink($model): string
    {
        $quality = $model->quality_rel ?? null;
        if ($quality === null) {
            return '';
        }

        $nameType = ucwords(str_replace('-', ' ', (string) optional($quality->nameRel)->type));
        $name = (string) optional($quality->nameRel)->name;
        $formName = (string) optional($quality->formRel)->form_name;
        $type = (string) optional($quality->typeRel)->name;

        return '<a href="javascript:void(0)"
                            data-nameType="' . e($nameType) . '"
                            data-name="' . e($name) . '"
                            data-formName="' . e($formName) . '"
                            data-type="' . e($type) . '"
                            class="view_quality_details">View Details</a>';
    }
}
