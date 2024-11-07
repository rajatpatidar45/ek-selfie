<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class OtpController extends Controller
{

    public   $otpExpiresTime = null;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function indexAction(){

        $remainingTime = null;
        $user = auth()->user();
        if(empty($user->otp)){
            return redirect()->route('artists.index');
        }
        $user_info =  DB::table('users')->where('id', $user->id)->first();
        if ($user_info && !is_null($user_info->otp_expires_time)) {
            $otpExpiresTime= Carbon::parse($user_info->otp_expires_time);
        } 
        if (isset($user) && isset($otpExpiresTime) &&   $otpExpiresTime->gte(Carbon::now())) {
            $remainingTime = $otpExpiresTime->diffInSeconds(Carbon::now(), true );
        }
        
        return view('auth.otp', compact('remainingTime'));
    }

    public function resendAction(Request $request){
        $user = auth()->user();
        $user->sendLoginOtp();
        
        Session::flash('resent', true);
        return redirect()->back();
    }

    public function verifyAction(Request $request){
        $request->validate([
            'otp' => 'required|min:6|max:6'
        ]);

        $user = Auth::user();
        // if($request->otp == $user->otp){
        //     $user->update(['otp' => null]);

        //     return redirect()->route('artists.index');
        // }

        if ($user && !is_null($user->otp_expires_time)) {
            $otpExpiresTime= Carbon::parse($user->otp_expires_time);
        }
        if($request->otp == $user->otp){
            if($otpExpiresTime < Carbon::now()){
                return redirect()->back()->with('error', 'OTP has expired, please request a new one');
            }
            $user->update(['otp' => null,'otp_expires_time'=>null]);
            return redirect()->route('artists.index');
        }

        throw ValidationException::withMessages(['otp' => 'Incorrect 2FA code. Try re-entering the code']);
    }
}
