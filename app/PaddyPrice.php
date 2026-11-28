<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\PaddyMandiModel;
use App\PaddyStateModel;
use App\PaddyQuality;


class PaddyPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'mandi',
        'state',
        'quality_id',
        'crop_year',
        'opening',
        'closing',
        'min_hand_cutting_price',
        'hand_cutting_price', // max hand cutting price
        'min_machine_cutting_price',
        'machine_cutting_price', // max machine cutting price
        'moisture',
        'total_arrivals',
        'change',
        'status'
    ];
    protected $table = "paddy_prices";
    protected $attributes = [
        'change' => 'stable',
        'status' => 1,
        'min_hand_cutting_price' => '----',
        'min_machine_cutting_price' => '----',
    ];

    /**
     * Explicit max aliases for API consumers (same value as hand/machine_cutting_price).
     */
    protected $appends = [
        'max_hand_cutting_price',
        'max_machine_cutting_price',
    ];

    public function getMaxHandCuttingPriceAttribute()
    {
        return $this->attributes['hand_cutting_price'] ?? null;
    }

    public function getMaxMachineCuttingPriceAttribute()
    {
        return $this->attributes['machine_cutting_price'] ?? null;
    }

    public function getMandi_rel()
    {
        return $this->belongsTo(PaddyMandiModel::class , 'mandi' , 'id');
    }
    public function getState_rel()
    {
        return $this->belongsTo(PaddyStateModel::class , 'state' , 'id');
    }
    public function quality_rel()
    {
        return $this->belongsTo(PaddyQuality::class , 'quality_id' , 'id');
    }




}