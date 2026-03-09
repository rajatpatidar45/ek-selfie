<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Printer extends Model
{
    use HasFactory;

    protected $fillable = [
        'printer_name',
        'total_pages',
        'remaining_pages',
        'status',
        'alert_4',
        'alert_3',
        'alert_2',
        'alert_1',
    ];

    protected $casts = [
        'alert_4' => 'datetime',
        'alert_3' => 'datetime',
        'alert_2' => 'datetime',
        'alert_1' => 'datetime',
    ];
}
