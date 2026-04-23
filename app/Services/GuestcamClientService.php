<?php
namespace App\Services;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\RegisterUser;
use App\Models\RegisterUserMeta;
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
          
            if(!empty($registration)){
                // Log::info('user registartion started');
                $register_user = RegisterUser::updateOrCreate(
                    ['email' => $registration['email']], // Condition to match existing user
                    [
                        'mail_recipient_id' => $registration['id'],
                        'locale' => $registration['locale'],
                        'mobile_number_country_code' => $registration['mobile_number_country_code'],
                        'mobile_number' => $registration['mobile_number'],
                        'first_name' => $registration['first_name'],
                        'last_name' => $registration['last_name'],
                        'postal_code' => $registration['postal_code'],
                        'birthdate' => $registration['birthdate'],
                        'accept_mail_newsletter' => isset($registration['accept_mail_newsletter']) ? (boolean)$registration['accept_mail_newsletter'] : false,
                    ]
                );
                if($register_user && $register_user->id ){
                    $key_arr = ['email','id','locale','mobile_number_country_code','mobile_number','first_name','last_name','postal_code','birthdate','accept_mail_newsletter','created_at','updated_at','deleted_at'];
                   foreach($registration as $key =>$value){
                        if(!in_array($key, $key_arr)){
                         $register_user_data = RegisterUserMeta::updateOrCreate(
                                [  'register_users_id' => $register_user->id,'key' => $key],
                                [
                                    'value' => $value,
                                ]
                            );
                        }
                        else{
                            continue;
                        }
                  
                    }
                }
    
            } 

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
        Log::info('inside GuestcamClientService@upload_media');
        $data = json_decode($data, true);
        // $mail_recipient_id = !empty($data['mail_recipient_id']) ? $data['mail_recipient_id'] : (config('services.app_env') == 'production' ? 51583 : 50014);
        $mail_recipient_id = !empty($data['mail_recipient_id']) ? $data['mail_recipient_id'] : null;
        $payload = [
            'name' => $data['name'],
            'secure_url' => $data['final_secure_url'],
            'resource_type' => $data['resource_type'] ?? "image",
            'public_id' => $data['public_id'],
            'width' => $data['width'],
            'height' => $data['height'],
            'bytes' => $data['bytes'],
            'mail_recipient_id' => $mail_recipient_id,
        ];

        Log::info('request payload for portal');

        try {
            Log::info('calling portal (/media-objects/data).');
            $response = $this->client->post("{$this->baseUrl}/media-objects/data", [
                'form_params' => $payload,
            ]);
            Log::info('response has came from portal (/media-objects/data).');
            $data = json_decode($response->getBody(), true);
            return response()->json($data);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $responseBody = $e->getResponse()->getBody()->getContents();
            $errors = json_decode($responseBody, true);
            Log::error('portal request failed', $errors ?? []);
            return response()->json([
                'error' => 'API call failed',
                'message' => $errors
            ], $e->getResponse()->getStatusCode());
        }
    }
}