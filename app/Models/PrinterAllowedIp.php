<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrinterAllowedIp extends Model
{
    use HasFactory;

    protected $fillable = ['ip_address'];
}
