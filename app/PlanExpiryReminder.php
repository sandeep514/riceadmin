<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PlanExpiryReminder extends Model
{
    protected $table = 'plan_expiry_reminders';

    protected $fillable = [
        'user_id',
        'days_before',
        'expiry_date',
        'sent_on',
        'email',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'sent_on' => 'date',
    ];
}
