<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegisterUserMeta extends Model
{
    use HasFactory;

    public $timestamps = false;
    
    protected $table = 'register_user_metas';

    protected $fillable = [
        'register_users_id',
        'key',
        'value'
    ];
}
