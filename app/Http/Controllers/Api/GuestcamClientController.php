<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GuestcamClientService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Services\CloudinaryService;
class GuestcamClientController extends Controller
{


    protected $guestcamClientService;
    protected $cloudinaryService;

    // Inject GuestcamClientService using Dependency Injection
    public function __construct(GuestcamClientService $guestcamClientService, CloudinaryService $cloudinaryService)
    {
        $this->guestcamClientService = $guestcamClientService;
        $this->cloudinaryService = $cloudinaryService;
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
        try{
            $fullUrl = null;
            Log::info('Upload media object called ', $request->all());
            Log::info('Upload media object called - Files:', $request->allFiles());
            if ($request->hasFile('final_secure_url')) {
                Log::info('inside file upload, cloudinary upload');
                $public_id = date('Ymd-His') . '_' . $request->event_id . '_' . rand(0, 1000);
                $folder = env('GUESTCAM_CLIENT_NAME') . "/" . env('GUESTCAM_EVENT_NAME') . "/assets/merged_images";
                $response = $this->cloudinaryService->uploadImage($request->file('final_secure_url'), $folder, $public_id);
                Log::info('Cloudinary upload response: ', $response);
                $fullUrl = $response['secure_url'];
            } else {
                Log::info('No file found in the request for final_secure_url');
            }
            Log::info('fullUrl: ' . $fullUrl);
            $data = [];
            $data['final_secure_url'] = $fullUrl ?? $request->final_secure_url;
            $data['mail_recipient_id'] = $request->mail_recipient_id;
            $data['event_id'] = $request->event_id;
            $data['secure_url'] = $request->secure_url;
            $data['public_id'] = $request->public_id ?? $response['public_id'];
            $data['height'] = $request->height ?? $response['height'];
            $data['width'] = $request->width ?? $response['width'];
            $data['bytes'] = $request->bytes ?? $response['bytes'];
            $data['resource_type'] = $request->resource_type;

            // ✅ Extract name from public_id
            $publicId = $request->public_id ?? $response['public_id'];
            $data['name'] = basename($publicId);

            Log::info('Data to be sent to upload_media');
            $response = $this->guestcamClientService->upload_media(json_encode($data));
            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('Upload media object failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'Upload media object failed.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
