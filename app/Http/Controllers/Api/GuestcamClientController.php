<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\StoreStatJob;
use App\Services\CloudinaryService;
use App\Services\GuestcamClientService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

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
        set_time_limit(120);
        try{
            $request->validate([
                // allow either an upload or an existing URL, but never arbitrary file types
                'final_secure_url' => $request->hasFile('final_secure_url')
                    ? ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm', 'max:512000']
                    : ['required', 'url', 'max:2048'],
                // 'secure_url' => ['nullable', 'url', 'max:2048'],
                'resource_type' => ['nullable', 'in:image,video'],
                'mail_recipient_id' => ['nullable', 'integer'],
                'event_id' => ['nullable', 'string', 'max:255'],
                'public_id' => ['nullable', 'string', 'max:255'],
                'height' => ['nullable', 'integer', 'min:1'],
                'width' => ['nullable', 'integer', 'min:1'],
                'bytes' => ['nullable', 'integer', 'min:1'],
            ]);
            
            Log::info('inside GuestcamClientController@mediaObjects');
            $fullUrl = null;
            $response = [];
            $event_id = Str::uuid(); //we do not have event id so we generate a random one.
            if ($request->hasFile('final_secure_url')) {
                Log::info('calling cloudinary upload', [
                    'original_name' => $request->file('final_secure_url')?->getClientOriginalName(),
                    'mime_type' => $request->file('final_secure_url')?->getClientMimeType(),
                    'size_bytes' => $request->file('final_secure_url')?->getSize(),
                    'size_mb' => $request->file('final_secure_url')?->getSize() !== null
                        ? round($request->file('final_secure_url')?->getSize() / (1024 * 1024), 2)
                        : null,
                ]);
                $public_id = date('Ymd-His') . '_' . $event_id . '_' . rand(0, 1000);
                $folder = config('guestcamclient.client_name') . "/" . config('guestcamclient.event_name') . "/assets/merged_images/" . date('Y-m-d');
                $response = $this->cloudinaryService->uploadImage($request->file('final_secure_url'), $folder, $public_id);
                $fullUrl = $response['secure_url'];
                Log::info('response has came from cloudinary.');
            } else {
                Log::info('No file found in the request for final_secure_url');
            }

            $mediaSecureUrl = $fullUrl ?? $request->final_secure_url;
            if (is_string($mediaSecureUrl) && preg_match('/\.webm(?=($|[?#]))/i', $mediaSecureUrl)) {
                $mediaSecureUrl = preg_replace('/\.webm(?=($|[?#]))/i', '.mp4', $mediaSecureUrl);
            }

            $data = [];
            $data['final_secure_url'] = $mediaSecureUrl;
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

            Log::info('calling guestcamClientService@upload_media');
            $response = $this->guestcamClientService->upload_media(json_encode($data));
            Log::info('response has came from guestcamClientService@upload_media.');

            $statPayload = $request->only([
                'camera_type',
                'hand_type',
                'team_id',
                'team_name',
                'media_id',
                'background_id',
                'ai_background',
                'standard_background',
                'filter_mode',
                'filter_name',
                'position',
                'is_kiosk_mode',
                'player_id',
                'player_name',
            ]);

            if (count(array_filter($statPayload, static fn ($value) => $value !== null && $value !== '')) > 0) {
                StoreStatJob::dispatch($statPayload);
            }

            Log::info('client-media api completed');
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
