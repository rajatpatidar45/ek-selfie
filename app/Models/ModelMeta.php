<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModelMeta extends Model
{
    use HasFactory;

    public $timestamps = false;
    
    protected $table = 'model_meta';

    protected $fillable = [
        'model_id',
        'model_type',
        'key',
        'value',
        'position',
    ];
}
