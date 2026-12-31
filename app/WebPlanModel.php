<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class WebPlanModel extends Model
{
    protected $table = 'web_plan';
    protected $fillable = [
        'title',
        'role_id',
        'category_id',
        'short_description',
        'description',
        'amount',
        'discount_percentage',
        'monthly_price',
        'quarterly_price',
        'yearly_price',
        'monthly_final_amount',
        'quarterly_final_amount',
        'yearly_final_amount',
        'monthly_discount_percentage',
        'quarterly_discount_percentage',
        'yearly_discount_percentage',
        'monthly_gst',
        'quarterly_gst',
        'yearly_gst',
        'is_INR',
        'is_USD',
        'status'
    ];

    public function getPlanKeyMap()
    {
        return $this->hasMany(WebPlanKeysMapModel::class , 'plan_id' , 'id');
    }

    public function roleRel()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    public function categoryRel()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * Recover a role label from auto-generated plan titles such as
     * Market_analyst_data_analytics_companies when the roles row is missing.
     */
    public static function roleNameFromPlanTitle(?string $title, ?string $categoryName = null): ?string
    {
        $title = trim((string) $title);
        if ($title === '') {
            return null;
        }

        $roleSlug = $title;
        $categorySlug = strtolower(str_replace(' ', '_', trim((string) $categoryName)));
        if ($categorySlug !== '') {
            $suffix = '_'.$categorySlug;
            if (str_ends_with(strtolower($title), $suffix)) {
                $roleSlug = substr($title, 0, -strlen($suffix));
            }
        }

        $roleSlug = trim(str_replace('_', ' ', $roleSlug));

        return $roleSlug !== '' ? ucwords($roleSlug) : null;
    }
}
