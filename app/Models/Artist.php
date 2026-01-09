<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;

class Artist extends Model
{
    use HasFactory;

    protected $fillable = [
        "name",'thumbnail','background_thumbnail','is_active','tshirt_thumbnail','team_id'
    ];

    public function assets()
    {
        return $this->hasMany(ArtistAsset::class,'artist_id');
    }

    public function videos()
    {
        return $this->hasMany(Video::class, 'artist_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function scopeActive($query){
        return $query->where('is_active', 1);
    }
}
