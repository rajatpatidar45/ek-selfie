<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlayerStat extends Model
{
    use HasFactory;
    protected $fillable = [
        'player_id',
        'player_name',
        'position',
        'type',
        'camera_type',
        'hand_type',
        'team_id',
        'team_name',
        'media_id',
        'background_id',
        'filter',
        'is_kiosk_mode',
    ];
}
