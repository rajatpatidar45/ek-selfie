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
    public function index()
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
        return view('home', $response);
    }
}
