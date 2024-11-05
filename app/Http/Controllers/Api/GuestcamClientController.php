<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;


class GuestcamClientController extends Controller
{
    /**
     * Fatching fileds from GuestCam portal.
     *
     * @return \Illuminate\Http\Response
     */
    public function getFields(Request $request) 
    {
        $base_url = env('VITE_GUESTCAM_BASE_URL').'/fields';
        $token = env('VITE_GUESTCAM_API_TOKEN');
        Log::info("FETCH FIELDS [BASE_URL =$base_url] [Token =$token]");

        try{
            
            $response = Http::withHeaders([
                'api-token' => $token,
                'Content-Type' =>  'application/json'
            ])->get($base_url);

            if ($response->successful()) {
                return response()->json($response->json());
            } else {
                return response()->json([
                    'error' => 'API call failed',
                    'message' => $response->json()
                ], $response->status());
            }

        }catch(\Exception $e){
            Log::error('API request failed: ' . $e->getMessage());

            return response()->json([
                'error' => 'An error occurred while fetching fields.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Register mail recepient to GuestCam portal.
     *
     * @return \Illuminate\Http\Response
     */
    public function register(Request $request)
    {
        Log::info('Post request for register user  : ' . $request->email);
        $base_url = env('VITE_GUESTCAM_BASE_URL').'/mail-recipient';
        $token = env('VITE_GUESTCAM_API_TOKEN');
        // Log::info("PUT MAIL-RECIPIENT [BASE_URL =$base_url] [Token =$token]");
        $data = $request->all();

        try{
            $response = Http::withHeaders([
                'api-token' => $token,
                'Content-Type' =>  'application/json'
            ])->post($base_url, $data);
            
            if ($response->successful()) {
                // return response()->json($response->json());
                $field_detail =  $response->toPsrResponse()->getBody();
                $registration = json_decode($field_detail);
                return $registration;
            } else {
                return response()->json([
                    'error' => 'API call failed',
                    'message' => $response->json()
                ], $response->status());
            }

        }catch(Exception $e){
            Log::error($e);
            return response()->json([
                'error' => 'An error occurred while registration.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
