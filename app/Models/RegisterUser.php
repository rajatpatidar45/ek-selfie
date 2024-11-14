<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegisterUser extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'email',
        'mail_recipient_id',
        'locale',
        'mobile_number_country_code',
        'mobile_number',
        'first_name',
        'last_name',
        'postal_code',
        'birthdate',
        'accept_mail_newsletter'
    ];
}

