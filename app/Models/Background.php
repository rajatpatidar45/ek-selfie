<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Background extends Model
{
    use HasFactory;
    
    public $fillable = [
        'name',
        'file_path',
        'background_image_url',
        'is_active',
        'camera_type',
        'background_image_public_id'
    ];
}
