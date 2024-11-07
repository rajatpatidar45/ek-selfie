<?php
namespace App\Services;

use Exception;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class GuestcamClientService {

    private $client;
    private $baseUrl;
    private $token;

public function __construct()
    {
        $this->baseUrl = config('guestcamclient.base_url');
        $this->token = config('guestcamclient.api_token');

        if (!$this->baseUrl || !$this->token) {
            Log::error('Base URL or API token is missing in configuration.');
        }
        $this->client = new GuzzleClient([
            'base_uri ' =>$this->baseUrl,
        ]);
    }

   
      function fetchRegistrationFields()
    {
        try {
            Log::info('fetchRegistrationFields called');
            Log::info('baseurl '.$this->baseUrl);

            $response = Http::withHeaders([
                'api-token' => $this->token,  // Use the class property
                'Content-Type' => 'application/json'
            ])->get("{$this->baseUrl}/fields");

            
            if ($response->successful()) {
                return response()->json($response->json());
            } else {
                return response()->json([
                    'error' => 'API call failed',
                    'message' => $response->json()
                ], $response->status());
            }
        } catch (\Exception $e) {
            Log::error('API request failed: ' . $e->getMessage());

            return response()->json([
                'error' => 'An error occurred while fetching fields.',
                'message' => $e->getMessage()
            ], 500);
        }
    }


     function do_registration($data)
    {
        try{
            $response = Http::withHeaders([
                'api-token' => $this->token,
                'Content-Type' =>  'application/json'
            ])->post("{$this->baseUrl}/mail-recipient",json_decode($data));
            Log::info('response '.$response);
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


    public function upload_media($data)
    {
        Log::info('Post request for Upload media object');
        try{
            Log::info($data);
            $response = Http::withHeaders([
                'api-token' => $this->token,
                'Content-Type' =>  'application/json'
            ])->post("{$this->baseUrl}/media-objects",json_decode($data));;
            if ($response->successful()) {
                return response()->json($response->json());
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
