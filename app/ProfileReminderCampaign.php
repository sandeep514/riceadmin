<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ProfileReminderCampaign extends Model
{
    protected $table = 'profile_reminder_campaigns';

    protected $fillable = [
        'sent_at',
        'incomplete_count',
        'emailed_count',
        'skipped_no_email',
        'sent_by',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public static function latestCampaign(): ?self
    {
        return static::query()->orderByDesc('sent_at')->orderByDesc('id')->first();
    }
}
