<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MediaToken extends Model
{
    use HasFactory;

    protected $fillable = ['media_id', 'token'];

    public function media()
    {
        return $this->belongsTo(Media::class);
    }
}
