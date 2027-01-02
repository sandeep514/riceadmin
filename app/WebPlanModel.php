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
     * Hyphens and underscores are ignored so Agri-Market still matches agrimarket.
     */
    public static function roleNameFromPlanTitle(?string $title, ?string $categoryName = null): ?string
    {
        $title = trim((string) $title);
        if ($title === '') {
            return null;
        }

        $tokens = preg_split('/[_\s]+/', $title) ?: [];
        $categoryCompact = self::compactLabel($categoryName);
        $roleTokens = $tokens;

        if ($categoryCompact !== '') {
            for ($i = 0; $i < count($tokens); $i++) {
                $rest = self::compactLabel(implode('', array_slice($tokens, $i)));
                if ($rest === $categoryCompact) {
                    $roleTokens = array_slice($tokens, 0, $i);
                    break;
                }
            }
        }

        $roleName = trim(implode(' ', array_map(static function ($token) {
            return str_replace('-', ' ', $token);
        }, $roleTokens)));

        return $roleName !== '' ? ucwords($roleName) : null;
    }

    public static function compactLabel(?string $value): string
    {
        return strtolower((string) preg_replace('/[^a-z0-9]+/i', '', (string) $value));
    }
}
