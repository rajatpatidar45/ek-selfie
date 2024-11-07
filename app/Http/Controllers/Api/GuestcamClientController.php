<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GuestcamClientService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;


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
            // Handle error
            return response()->json(['error' => 'Failed to fetch registration fields.'], 500);
        }
    }

    public function register(Request $request)
    {
          try {
            $data = $request->all();
            $response = $this->guestcamClientService->do_registration(json_encode($data));
            return response()->json($response);
         } catch (\Exception $e) {
            Log::error('Registration failed: ' . $e->getMessage());
            return response()->json(['error' => 'Registartion failed.'], 500);
        }
    }


    public function mediaObjects(Request $request)
    {
          try {
            $data = $request->all();
            Log::info('data '.$data);
            $response = $this->guestcamClientService->upload_media(json_encode($data));
            return response()->json($response);
         } catch (\Exception $e) {
            Log::error('Upload media object failed: ' . $e->getMessage());
            return response()->json(['error' => 'Upload media object failed.'], 500);
        }
    }
}
