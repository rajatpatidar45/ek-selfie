<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArtistAsset extends Model
{
    use HasFactory;
    protected $fillable = ['thumbnail', 'fullimage','artist_id','facingmode','locale'];


    public function artist()
    {
        return $this->belongsTo(Artist::class);
    }
}
