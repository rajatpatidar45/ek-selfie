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
        $userKey =  Session::getId();
        
        $host = $request->getHost();
        $is_kiosk_enabled = false;
        $is_passcode_validated = true;

        $is_kiosk_enabled = str_starts_with($host, 'kiosk.') ? true : false;
        $is_passcode_validated = $is_kiosk_enabled ? false : true;

        // $host = $request->getRequestUri();
        // Log::info("Request Host: " . $host);
       

        // if (strpos($host, '?') !== false) {
        //     $afterQuestionMark = substr($host, strpos($host, '?') + 1);
        //     if (stripos($afterQuestionMark, 'kiosk') !== false) {
        //         $is_passcode_validated = false;
        //     }
        // }

        // Temporary kiosk detection using query string
        // if ($request->has('kiosk')) {
        //     $is_kiosk_enabled = true;
        //     $is_passcode_validated = false;
        // }

        if (Cache::get("has_passed_test_gate_{$userKey}", false) == true) {
            $is_staging_enabled = false;
            $is_passcode_validated = true;
        }

        // Log::info('is_passcode_validated: ' . ($is_passcode_validated ? 'true' : 'false'));
        // Log::info('is_staging_enabled: ' . ($is_staging_enabled ? 'true' : 'false'));
        // Log::info('is_kiosk_enabled: ' . ($is_kiosk_enabled ? 'true' : 'false'));

        // $ip_address = $request->header('X-Forwarded-For');

        return view('home', $response, compact(['is_staging_enabled', 'is_kiosk_enabled', 'is_passcode_validated']));
    }
}
