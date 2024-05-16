<?php


namespace App\Services;


use App\DTO\FileResource;
use App\Models\UserMedia;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ImageUploadServiceImpl implements ImageUploadService
{

    function upload(UploadedFile $file): FileResource
    {
        Log::info('[UPLOADING] START');
        try {
            $saved_file =  Storage::putFile('/public/captured_images', $file);

            $path = Storage::url($saved_file);
            UserMedia::create([
                'source_url'=>env('APP_URL').$path,
                'user_id'=>null,
            ]);
        }catch (\Exception $exception) {
            Log::error($exception);
        } finally {
            Log::info('[UPLOADING] FINISH');
        }

        return new FileResource($path);
    }

    function uploadFile(UploadedFile $file, string $folder = "uploads", $name = null): FileResource
    {
        try {
            if(empty($name)){
                $name = time().'.'.$file->getClientOriginalExtension();
            }
            $saved_file = Storage::putFileAs($folder, $file, $name);
            $path = Storage::url($saved_file);
            
        }catch (\Exception $exception) {
            Log::error($exception);
        } finally {
            Log::info('[UPLOADING] FINISH');
        }

        return new FileResource($path);
    }

    function removeFile(string $path): void{
        try {
            Log::info(file_exists( public_path($path)));
            if(file_exists( public_path($path))){
                unlink(public_path($path));
            }
            
        }catch (\Exception $exception) {
            Log::error($exception);
        }
    }
}
