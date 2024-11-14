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
                        'accept_mail_newsletter' => $registration['accept_mail_newsletter'],
                    ]
                );
                if($register_user && $register_user->id ){
                    Log::info('Registration user id'.$register_user->id);
                    $key_arr = ['email','id','locale','mobile_number_country_code','mobile_number','first_name','last_name','postal_code','birthdate','accept_mail_newsletter','created_at','updated_at','deleted_at'];
                   foreach($registration as $key =>$value){
                        if(!in_array($key, $key_arr)){
                         Log::info('key inserted or updated'.$key);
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
                  Log::info('Registration meta insert or updated successfully');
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