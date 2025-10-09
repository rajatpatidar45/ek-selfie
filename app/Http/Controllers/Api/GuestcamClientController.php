<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GuestcamClientService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class GuestcamClientController extends Controller
{


    protected $guestcamClientService;

    // Inject GuestcamClientService using Dependency Injection
    public function __construct(GuestcamClientService $guestcamClientService)
    {
        $this->guestcamClientService = $guestcamClientService;
    }
    
    public function getFields(Request $request)
    {
        try {
            Log::info('getFields called');
            $fields = $this->guestcamClientService->fetchRegistrationFields();
            return response()->json($fields);


        } catch (\Exception $e) {
            // Log::error('API request failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while fetching fields.',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function register(Request $request)
    {
        $request->validate([
            'fields' => 'required|array',
            'locale' => 'required|string',
            'email'  => 'required|email'
        ]);
        try {
            $data = $request->all();
            $response = $this->guestcamClientService->do_registration(json_encode($data));
            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('Registration failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'Registartion failed.',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function mediaObjects(Request $request)
    {
        // dd($request->all());

        // if (!$request->has('file')) {
        //     return response()->json([
        //         'error' => 'No file uploaded',
        //         'message' => 'File is required.'
        //     ], 422);
        // }
       
        // // dd($request->file());
        // $validator = Validator::make($request->all(), [
        //     'file' => 'required|mimes:png,jpg,jpeg,webp,gif',
        //     'mail_recipient_id' => 'required|numeric',
        //     'event_id' => 'required|numeric',
        // ]);
        
       
        // $metadata = "mail_recipient_id=".$request->mail_recipient_id."|event_id=".$request->event_id;
        // $file = $request->file('file'); // Retrieve the uploaded file
        // $mimeType = $file->getMimeType();
         
        // if (strpos($mimeType, 'video/') === 0) {
        //     $fileType = 'video';
        // }else{
        //     $fileType = 'image';
        // }

        // $cloudinaryUrl = env('VITE_CLOUDINARY_BASE_URL').'/'.$fileType.'/upload';
        // Log::info('cloudinary api url : '.$cloudinaryUrl);
        
        // $public_id = date('Ymd-His').'_'.$request->event_id.'_'.rand(0, 1000);
        // $folder = env('VITE_GUESTCAM_CLIENT_NAME')."/".env('VITE_GUESTCAM_EVENT_NAME')."/".date("Y-m-d");
        // $upload_preset = env('VITE_CLOUDINARY_CLOUD_PRESET');

        // $data = [
        //     'upload_preset' => $upload_preset,
        //     'folder' => $folder,
        //     'public_id' => $public_id,
        //     'context' => $metadata
        // ];

        try{
            // Log::info($data);
            // $response = Http::attach(
            //     'file',
            //     file_get_contents($file->getRealPath()),
            //     $file->getClientOriginalName() 
            // )->post($cloudinaryUrl, $data);

            // if ($response->successful()) {
            //     Log::info('media successfully upload on cloudinary');
            //     $data = $response->json();
            //     $data['mail_recipient_id'] = $request->mail_recipient_id;
            //     $data['name'] = $public_id;

            //     // Call the upload_media method in GuestcamClientService
                // $file = json_decode($request->file, true);
                $data = [];
                $data['final_secure_url'] = $request->final_secure_url;
                $data['mail_recipient_id'] = $request->mail_recipient_id;
                $data['event_id'] = $request->event_id;
                $data['secure_url'] = $request->secure_url;
                $data['public_id'] = $request->public_id;
                $data['height'] = $request->height;
                $data['width'] = $request->width;
                $data['bytes'] = $request->bytes;
                $data['resource_type'] = $request->resource_type;
                Log::info('Data to be sent to upload_media');
                $response = $this->guestcamClientService->upload_media(json_encode($data));
                return response()->json($response);
            // } else {
            //     return response()->json([
            //         'error' => 'API call failed',
            //         'message' => $response->json()
            //     ], $response->status());
            // }

            
        } catch (\Exception $e) {
            Log::error('Upload media object failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'Upload media object failed.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
