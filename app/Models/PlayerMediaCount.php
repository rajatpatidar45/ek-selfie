<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlayerMediaCount extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'player_id',
        'media_id',
        'count',
        'type',
        'position',
        'is_kiosk_mode',
    ];
}
