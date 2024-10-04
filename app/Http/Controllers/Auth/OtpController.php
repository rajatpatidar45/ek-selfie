<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class OtpController extends Controller
{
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
        $user = auth()->user();
        if(empty($user->otp)){
            return redirect()->route('artists.index');
        }
        
        return view('auth.otp');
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
        if($request->otp == $user->otp){
            $user->update(['otp' => null]);

            return redirect()->route('artists.index');
        }

        throw ValidationException::withMessages(['otp' => 'Incorrect 2FA code. Try re-entering the code']);
    }
}
