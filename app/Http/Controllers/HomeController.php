<?php

namespace App\Http\Controllers;

use App\Models\AppSettings;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $fields = [];
        try{
            // $PATH = env('VITE_GUESTCAM_BASE_URL').'/fields';
            // $res = Http::get($PATH);

            // $fields = $res->json();
        }catch(Exception $e){
            Log::error($e);
        }

        $response['app_settings'] = AppSettings::get()->pluck('value', 'key')->toArray();
        $response['fields'] = $fields;
        $nonce = request()->get('nonce');
        $response['nonce'] = $nonce;
        $is_staging_enabled = AppSettings::where('key', 'is_protected')->where('value', 1)->exists();
        $is_staging_enabled = $is_staging_enabled ? true : false;
        $is_kiosk_protection_enabled = AppSettings::where('key', 'is_kiosk_protected')->where('value', 1)->exists();
        $is_kiosk_protection_enabled = $is_kiosk_protection_enabled ? true : false;
        $host = $request->getHost();
        $is_kiosk_enabled = config('services.app_env') != 'local' ? preg_match('/(^|-)kiosk(-|\.|$)/', $request->getHost()) === 1 : config('services.is_kiosk_mode_on') ;
        $is_passcode_validated = true;
        $cookieName = $is_kiosk_enabled ? 'kiosk_passcode_validated' : 'app_passcode_validated';
        $is_passcode_validated = $request->cookie($cookieName) === '1';
        return view('home', $response, compact(['is_staging_enabled', 'is_kiosk_enabled', 'is_passcode_validated','is_kiosk_protection_enabled']));
    }
}
