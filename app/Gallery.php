<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    protected $table = "gallery";
    protected $fillable = ['title', 'description' ,'attachment' ,'spec' ,'amount', 'type','attachment2', 'attachment3', 'attachment4', 'attachment5', 'video'];

    protected $appends = ['video_url'];

    public function getVideoUrlAttribute()
    {
        $video = trim((string) ($this->attributes['video'] ?? ''));

        return $video !== '' ? asset('uploads/gallery/' . $video) : null;
    }
}
