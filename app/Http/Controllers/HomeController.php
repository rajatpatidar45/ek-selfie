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
        if (Cache::get("has_passed_test_gate_{$userKey}", false) == true) {
            $is_staging_enabled = false;
        }
        $app_id_address = AppSettings::where('key', 'ip_address')->pluck('value')->first() ?? '';
        $ip_address = $request->ip();
        // $ip_address = $request->header('X-Forwarded-For');

        return view('home', $response, compact(['is_staging_enabled', 'ip_address', 'app_id_address']));
    }
}
