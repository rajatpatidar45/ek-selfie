<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CloudinarySignatureController extends Controller
{
    public function generateSignature(Request $request): array
    {
        try {
            $event_id = Str::uuid(); //we do not have event id so we generate a random one.
            $timestamp = time();
            $public_id = $timestamp . '_' . $event_id . '_' . rand(0, 1000);
            $folder = config('guestcamclient.client_name') . "/" . config('guestcamclient.event_name') . "/assets/camara_images/" . date('Y-m-d');

            $params_to_sign = [
                'timestamp' => $timestamp,
                'public_id' => $public_id,
                'folder'    => $folder,
            ];

            ksort($params_to_sign);
            $to_sign = urldecode(http_build_query($params_to_sign));
            $signature = sha1($to_sign . config('cloudinary.api_secret'));

            return [
                'signature' => $signature,
                'timestamp' => $timestamp,
                'api_key'   => config('cloudinary.api_key'),
                'folder'    => $folder,
                'public_id' => $public_id,
            ];
        } catch (\Exception $e) {
            Log::error('Error generating Cloudinary signature: ' . $e->getMessage());
            return [
                'error' => 'Failed to generate Cloudinary signature. Please try again later.',
                'description' => $e->getMessage()
            ];
        }
    }
}
