<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImageZip extends Model
{
    use HasFactory;
    protected $fillable = ['zip_url','is_download','user_id','start_date','end_date','status','job_id'];
}