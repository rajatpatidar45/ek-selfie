<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Mail\SendOtpMail;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'guest_printer_id',
        'opt_in',
        'otp',
        'otp_expires_time',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function sendLoginOtp(){
        $user = auth()->user();
        $otp = random_int(100000, 999999);
        
        $durationInMinutes = env('SET_OTP_EXPIRE_TIME',2);
        $otp_expires_time = Carbon::now()->addMinutes($durationInMinutes);
        $user->update(['otp' => $otp, 'otp_expires_time'=>$otp_expires_time]);

        try{
            Log::info('send OTP ['.$otp.'] mail to user ['.$user->email.']');
            Mail::to($user->email)->send(new SendOtpMail($otp));
        }catch(Exception $e){
            Log::error($e);
        }
    }

    public function guestPrinters(): BelongsToMany
    {
        return $this->belongsToMany(Printer::class, 'guest_user_printers', 'user_id', 'printer_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('user')
            ->logOnly([
                'name',
                'email',
                'role',
                'guest_printer_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => $eventName);
    }
}
