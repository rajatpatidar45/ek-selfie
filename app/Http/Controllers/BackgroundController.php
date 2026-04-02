<?php

namespace App\Http\Controllers;

use App\Models\Background;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\CloudinaryService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BackgroundController extends Controller
{
    protected $cloudinaryService;
    public function __construct(CloudinaryService $cloudinaryService)
    {
        $this->cloudinaryService = $cloudinaryService;
    }

    public function indexAction(Request $request)
    {
        $response = Background::orderBy('created_at', 'DESC')->paginate(10);

        // if (!empty($request->search)) {
        //     $query->where('name', 'like', '%' . $request->search . '%');
        // }
        // $response = $query->orderBy('name', 'ASC')->get();
        return view('background.index', compact('response'));
    }

    public function storeAction(Request $request)
    {
        $isSelfie = $request->input('camera_type') === 'selfie';

        $request->merge([
            'render_in_app' => $isSelfie ? true : $request->boolean('render_in_app'),
            'render_in_kiosk' => $isSelfie ? false : $request->boolean('render_in_kiosk'),
        ]);

        $request->validate(
            [
                'status' => 'required|in:0,1',
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'name')->where(function ($query) use ($request) {
                        return $query->where('camera_type', $request->camera_type);
                    }),
                ],
                'background_image' => 'required|image|max:20480|dimensions:min_width=100,min_height=100,max_width=10000,max_height=10000',
                'camera_type' => 'required|in:portrait,selfie',
                'message' => 'nullable|string',
                'fr_name' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'fr_name')->where(function ($query) use ($request) {
                        return $query->where('camera_type', $request->camera_type);
                    }),
                ],
                'nl_name' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'nl_name')->where(function ($query) use ($request) {
                        return $query->where('camera_type', $request->camera_type);
                    }),
                ],
                'de_name' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'de_name')->where(function ($query) use ($request) {
                        return $query->where('camera_type', $request->camera_type);
                    }),
                ],
                'fr_message' => 'nullable|string',
                'nl_message' => 'nullable|string',
                'de_message' => 'nullable|string',
                'render_in_app' => 'required|boolean',
                'render_in_kiosk' => 'required|boolean',
            ],
            [
                'background_image.dimensions' => 'The background image must be between 100x100 and 10000x10000 pixels.',
                'background_image.max' => 'The background image may not be greater than 20MB.',
            ]
        );

        try {
            if ($request->hasFile('background_image')) {
                
                $file = $request->file('background_image'); // Retrieve the uploaded file
                $mimeType = $file->getMimeType();

                if (strpos($mimeType, 'video/') === 0) {
                    $fileType = 'video';
                } else {
                    $fileType = 'image';
                }
                Log::info('event_id: ' . $request->event_id);
                $event_id = Str::uuid(); //we do not have event id so we generate a random one.
                // $cloudinaryUrl = env('VITE_CLOUDINARY_BASE_URL') . '/' . $fileType . '/upload';
                // Log::info('cloudinary api url : ' . $cloudinaryUrl);

                $public_id = date('Ymd-His') . '_' . $event_id . '_' . rand(0, 1000);
                $folder = config('guestcamclient.client_name') . "/" . config('guestcamclient.event_name') . "/assets/background_images";
                Log::info('folder: ' . $folder . ' public_id: ' . $public_id);
                // $upload_preset = env('VITE_CLOUDINARY_CLOUD_PRESET');

                $response = $this->cloudinaryService->uploadImage($request->file('background_image'), $folder, $public_id);

                $background_image_url = $response['secure_url'];
                $background_image_public_id = $response['public_id'];
            } else {
                $background_image_url = null;
                $background_image_public_id = null;
            }
            Log::info('background_image_url: ' . $background_image_url);
            $data = [
                'is_active' => $request->status,
                'name' => $request->name,
                'message' => $request->message,
                'fr_name' => $request->fr_name,
                'nl_name' => $request->nl_name,
                'de_name' => $request->de_name,
                'fr_message' => $request->fr_message,
                'nl_message' => $request->nl_message,
                'de_message' => $request->de_message,
                'background_image_url' => $background_image_url,
                'camera_type' => $request->camera_type,
                'background_image_public_id' => $background_image_public_id,
                'render_in_app' => $request->boolean('render_in_app'),
                'render_in_kiosk' => $request->boolean('render_in_kiosk'),
            ];
            Background::create($data);
            return response()->json(['status' => 'true', 'message' => 'Background created successfully']);
        } catch (\Exception $e) {
            Log::error('BackgroundController@storeAction: ' . $e->getMessage());
            return response()->json(['status' => 'false', 'message' => 'Something went wrong']);
        }
    }

    public function editAction(Request $request)
    {
        try {
            $id = $request->id;
            $background = Background::find($id);
            return response()->json(['status' => 'true', 'data' => $background]);
        } catch (\Exception $e) {
            Log::error('BackgroundController@editAction: ' . $e->getMessage());
            return response()->json(['status' => 'false', 'message' => 'Something went wrong']);
        }
    }

    public function updateAction(Request $request)
    {
        $isSelfie = $request->input('editCameraType') === 'selfie';

        $request->merge([
            'editStatus' => $request->boolean('editStatus'),
            'editRenderInApp' => $isSelfie ? true : $request->boolean('editRenderInApp'),
            'editRenderInKiosk' => $isSelfie ? false : $request->boolean('editRenderInKiosk'),
        ]);

        $request->validate(
            [
                'editName' => [
                    'required',
                    'string',
                    Rule::unique('backgrounds', 'name')
                        ->where(function ($query) use ($request) {
                            return $query->where('camera_type', $request->editCameraType);
                        })
                        ->ignore($request->editId),
                ],
                'editCameraType' => 'required|in:portrait,selfie',
                'editId' => 'required|integer',
                'editLogo' => 'nullable|image',
                'editStatus' => 'required|boolean',
                'editMessage' => 'nullable|string',
                'editFrName' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'fr_name')
                        ->where(function ($query) use ($request) {
                            return $query->where('camera_type', $request->editCameraType);
                        })
                        ->ignore($request->editId),
                ],
                'editNlName' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'nl_name')
                        ->where(function ($query) use ($request) {
                            return $query->where('camera_type', $request->editCameraType);
                        })
                        ->ignore($request->editId),
                ],
                'editDeName' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('backgrounds', 'de_name')
                        ->where(function ($query) use ($request) {
                            return $query->where('camera_type', $request->editCameraType);
                        })
                        ->ignore($request->editId),
                ],
                'editFrMessage' => 'nullable|string',
                'editNlMessage' => 'nullable|string',
                'editDeMessage' => 'nullable|string',
                'editRenderInApp' => 'required|boolean',
                'editRenderInKiosk' => 'required|boolean',
            ],
            [
                'editName.required' => 'The name field is required',
                'editName.string' => 'The name field must be a string',
                'editCameraType.required' => 'The camera type field is required',
                'editCameraType.in' => 'The camera type must be portrait or selfie',
            ]
        );

        // $booth_model = $request->booth_model;
        try {
            $background = Background::find($request->editId);
            if (!$background) {
                Log::warning('Background not found', ['editId' => $request->editId]);
                return response()->json(['status' => 'false', 'message' => 'Background not found']);
            }
            $image_path = $background->background_image_url;
            Log::info('image_path: ' . $image_path);
            if ($request->hasFile('editLogo')) {
                $folder = config('guestcamclient.client_name') . "/" . config('guestcamclient.event_name') . "/assets/background_images";
                $publicId = date('Ymd-His') . '_' . $request->event_id . '_' . rand(0, 1000);
                $response = $this->cloudinaryService->updateImage($request->file('editLogo'), $folder, $publicId, $image_path);
            }

            $data = [
                'id' => $request->editId,
                'is_active' => $request->editStatus,
                'name' => $request->editName,
                'message' => $request->editMessage,
                'fr_name' => $request->editFrName,
                'nl_name' => $request->editNlName,
                'de_name' => $request->editDeName,
                'fr_message' => $request->editFrMessage,
                'nl_message' => $request->editNlMessage,
                'de_message' => $request->editDeMessage,
                'camera_type' => $request->editCameraType,
                'background_image_url' => $response['secure_url'] ?? $background->background_image_url,
                'background_image_public_id' => $response['public_id'] ?? $background->background_image_public_id,
                'render_in_app' => $request->boolean('editRenderInApp'),
                'render_in_kiosk' => $request->boolean('editRenderInKiosk'),
            ];

            $background->update($data);
            return response()->json(['status' => 'true', 'message' => 'Background updated successfully']);
        } catch (\Exception $e) {
            Log::error('BackgroundController@update: ' . $e->getMessage());
            return response()->json(['status' => 'false', 'message' => 'Something went wrong']);
        }
    }

    public function destroyAction(Request $request)
    {
        Log::info('inside destroyAction');
        $id = $request->id;
        try {
            $background = Background::find($id);
            if (!$background) {
                Log::warning('Background not found', ['id' => $id]);
                return response()->json(['status' => 'false', 'message' => 'Background not found']);
            }
            $url = $background->background_image_public_id ?? null;
            Log::info('url' . $url);
            if ($url) {
                $this->cloudinaryService->deleteImage($url);
            }
            $background->delete();
            return redirect()->route('background.index')->with('success', 'Background deleted successfully');
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
