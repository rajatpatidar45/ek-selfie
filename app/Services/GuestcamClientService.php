<?php
namespace App\Services;
use Illuminate\Support\Facades\Log;
use Exception;
class GuestcamClientService {

    private $client;
    private $baseUrl;

    public function __construct($baseUrl,$client)
    {
        $this->baseUrl = $baseUrl;

        if (!$this->baseUrl) {
            Log::error('Base URL is missing in configuration.');
        }
        $this->client = $client;
    }

   
    function fetchRegistrationFields()
    {
        
        // Log::info('fetchRegistrationFields called');
        // Log::info('baseurl '.$this->baseUrl);

        $response = $this->client->get("{$this->baseUrl}/fields");
            if ($response->getStatusCode() == 200) {
            return response()->json(json_decode($response->getBody()->getContents(), true));
        } else {
            Log::info('api called failed for getting field');
            return response()->json([
                'error' => 'API call failed',
                    'message' => json_decode($response->getBody()->getContents(), true)
            ], $response->getStatusCode());
        }
       
    }


    function do_registration($data)
    {
       
        $data = json_decode($data, true); 
        $response = $this->client->post("{$this->baseUrl}/mail-recipient",['json' => $data]);

        if ($response->getStatusCode() == 200) {
            $responseBody = $response->getBody()->getContents();
            $registration = json_decode($responseBody, true); 
            return $registration;
        } else {
            return response()->json([
                'error' => 'API call failed',
                'message' => json_decode($response->getBody()->getContents(), true)
            ], $response->getStatusCode());
        }

    }


    public function upload_media($data)
    {
        Log::info('Post request for Upload media object');
        
        $data = json_decode($data); 
        $response = $this->client->post("{$this->baseUrl}/media-objects/data",['json' => $data]);
        if ($response->getStatusCode() == 200) {
            Log::info('media object data api run successfully');
            return response()->json(json_decode($response->getBody()->getContents(), true));
        } else {
            Log::error('media object data api faild');
            return response()->json([
                'error' => 'API call failed',
                'message' => json_decode($response->getBody()->getContents(), true)
            ], $response->getStatusCode());
        }
    }
}