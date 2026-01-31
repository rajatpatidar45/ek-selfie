<?php

namespace App\Http\Controllers;

use App\Models\AppSettings;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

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
        $userKey =  Session::getId();
        
        $host = $request->getHost();
        $is_kiosk_enabled = preg_match('/(^|-)kiosk(-|\.|$)/', $request->getHost()) === 1;
        Log::info('HomeController', [
            'host' => $host,
            'is_kiosk_enabled' => $is_kiosk_enabled,
        ]);
        $is_passcode_validated = true;
        $staging_cache_key = "has_passed_test_gate_{$userKey}";
        $kiosk_cache_key = "has_passed_kiosk_test_gate_{$userKey}";
        $is_passcode_validated = $is_kiosk_enabled ? Cache::has($kiosk_cache_key): Cache::has($staging_cache_key);
        Log::info('Blade check', [
            'is_staging_enabled' => $is_staging_enabled,
            'is_kiosk_enabled' => $is_kiosk_enabled,
            'is_kiosk_protection_enabled' => $is_kiosk_protection_enabled,
            'is_passcode_validated' => $is_passcode_validated,
        ]);
        return view('home', $response, compact(['is_staging_enabled', 'is_kiosk_enabled', 'is_passcode_validated','is_kiosk_protection_enabled']));
    }
}
