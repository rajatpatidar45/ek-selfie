<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImageUploadRequest;
use App\Models\UserMedia;
use App\Services\ImageUploadService;
use App\Utils\FileUtils;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use mysql_xdevapi\Exception;

class ImageUploadController extends Controller
{
    // private ImageUploadService $imageUploadService;

    // public function __construct(ImageUploadService $imageUploadService)
    // {
    //    $this->imageUploadService = $imageUploadService;
    // }


    //
    public function upload(ImageUploadRequest $request)
    {
        Log::info('[UPLOADING] START');
        try {
            $request->validated();
            $upload_file = $request->file('image');
            $user_id = $request->user_id;
            $saved_file =  Storage::putFile('/public/captured_images', $upload_file);

            $path = Storage::url($saved_file);
            UserMedia::create([
                'source_url'=>env('APP_URL').$path,
                'user_id'=>$user_id,
            ]);
        }catch (\Exception $exception) {
            Log::error($exception);
        } finally {
            Log::info('[UPLOADING] FINISH');
        }

        return response()->json([
            'message'=>'Image uploaded succesfully',
            'image_url' => $path

        ]);
    }
}
