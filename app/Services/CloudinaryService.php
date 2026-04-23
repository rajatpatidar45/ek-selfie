<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CloudinaryService
{
    public function uploadImage($file, $folder, $publicId): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $resourceType = in_array($extension, ['mp4', 'webm', 'ogg']) ? 'video' : 'image';
        $time = Carbon::now()->format('Ymd-His');
        Log::info('hitting the main cloudinary upload url');
        $upload = cloudinary()->upload($file->getRealPath(), [
            'folder' => $folder,
            'resource_type' => $resourceType,
            'public_id' => $publicId,
        ]);
        Log::info('response has came from the main cloudinary upload url');
        $response = $upload->getResponse(); // ✅ correct way to access data
        return [
            'secure_url' => $response['secure_url'],
            'public_id'  => $response['public_id'],
            'bytes'      => $response['bytes'],
            'width'      => $response['width'],
            'height'     => $response['height'],
        ];
    }

    public function updateImage($file, $folder, $publicId, $old_url): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $resourceType = in_array($extension, ['mp4', 'webm', 'ogg']) ? 'video' : 'image';
        $time = Carbon::now()->format('Ymd-His');
        Log::info('old_url ' . $old_url);
        $c_publicId = $this->getPublicId($old_url, $folder);
        Log::info('c_publicId ' . $c_publicId);
        $deleteExtension = strtolower(pathinfo($old_url, PATHINFO_EXTENSION)); // for getting resourceType so that we can delete video also
        Log::info('deleteExtension: ' . $deleteExtension);
        $deleteResourceType = in_array($deleteExtension, ['mp4', 'webm', 'ogg']) ? 'video' : 'image';
        Log::info('deleteResourceType: ' . $deleteResourceType);
        cloudinary()->destroy($c_publicId, ['resource_type' => $deleteResourceType]);

        $upload = cloudinary()->upload($file->getRealPath(), [
            'folder' => $folder,
            'resource_type' => $resourceType,
            'public_id' => $publicId,
        ]);

        return [
            'secure_url' => $upload->getSecurePath(),
            'public_id' => $upload->getPublicId(),
        ];
    }

    public function deleteImage($old_url)
    {
        Log::info('old_url in deleteImage: ' . $old_url);
        $urlParts = explode('proximus', $old_url);
        $publicId = explode('.', end($urlParts))[0];
        $c_publicId = 'proximus' . $publicId;
        $extension = strtolower(pathinfo($old_url, PATHINFO_EXTENSION)); // for getting resourceType so that we can delete video also
        Log::info('extension: ' . $extension);
        $resourceType = in_array($extension, ['mp4', 'webm', 'ogg']) ? 'video' : 'image'; //
        Log::info('resourceType: ' . $resourceType);
        Log::info('publicId in deleteImage: ' . $c_publicId);
        cloudinary()->destroy($c_publicId, ['resource_type' => $resourceType]);
    }

    public function getPublicId($old_url, $folder)
    {
        $urlParts = explode('/', $old_url);
        $publicId = explode('.', end($urlParts))[0];
        return $folder . "/" . $publicId;
    }
}
