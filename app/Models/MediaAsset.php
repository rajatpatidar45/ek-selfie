<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    protected $fillable = ['media_id', 'locale', 'asset_webm', 'asset_mp4', 'job_id'];
    use HasFactory;

    public function media()
    {
        return $this->belongsTo(Media::class);
    }
}
