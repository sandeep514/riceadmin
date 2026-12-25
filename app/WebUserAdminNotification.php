<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class WebUserAdminNotification extends Model
{
    protected $table = 'web_user_admin_notifications';

    protected $fillable = [
        'user_id',
        'changed_sections',
        'stage_label',
        'message',
        'changes',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'changes' => 'array',
        'is_read' => 'integer',
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
