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
        try{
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

            // ✅ Extract name from public_id
            $publicId = $request->public_id;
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
