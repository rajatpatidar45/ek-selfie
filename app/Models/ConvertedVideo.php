<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConvertedVideo extends Model
{
    use HasFactory;
    protected $fillable = [
        'job_id',
        'webm_file_path',
        'mp4_file_path',
    ];
}
