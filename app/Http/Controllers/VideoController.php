<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessVideosJob;
use Illuminate\Support\Facades\Validator;

class VideoController extends Controller
{
    public function index()
    {
        return view('video.index');
    }

    public function getVideos(Request $request)
    {
        $videoUrl1 = "https://res.cloudinary.com/guestcam/video/upload/v1765887483/alexis_v1_1_qvm7xh.mov"; //154mb
        $videoUrl2 = "https://res.cloudinary.com/guestcam/video/upload/v1765887569/alexis_v1_4_xus5ej.mov"; //155mb
        $videoUrl3 = "https://res.cloudinary.com/guestcam/video/upload/v1765797283/alexis_v1_3_tj7yur.mov"; //128 mb
        $videoUrl4 = "https://res.cloudinary.com/guestcam/video/upload/v1765797346/alexis_v1_2_rumgds.mov"; //132mb

        // $videoUrl1 = "https://res.cloudinary.com/dcvgx1mfr/video/upload/v1765773255/alexis_v1_2_compressed_h4vfy4.mov"; //58mb
        // $videoUrl2 = "https://res.cloudinary.com/dcvgx1mfr/video/upload/v1765773208/alexis_v1_3_compressed_dmucjb.mov"; //54mb

        // $validator = Validator::make($request->all(), [
        //     'video1' => 'required|file',
        //     'video2' => 'required|file',
        // ]);

        // if ($validator->fails()) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'Validation error',
        //         'errors' => $validator->errors()
        //     ], 422);
        // }

        // $storagePath = storage_path('app');
        // $processingDir = $storagePath . '/processing';

        // // Ensure processing folder exists
        // if (!file_exists($processingDir)) {
        //     mkdir($processingDir, 0775, true);
        // }

        // // Move uploaded videos to processing folder
        // $video1FullPath = $processingDir . '/vid1_' . uniqid() . '.' . $request->file('video1')->getClientOriginalExtension();
        // $video2FullPath = $processingDir . '/vid2_' . uniqid() . '.' . $request->file('video2')->getClientOriginalExtension();

        // $request->file('video1')->move($processingDir, basename($video1FullPath));
        // $request->file('video2')->move($processingDir, basename($video2FullPath));

        // Dispatch background job
        // ProcessVideosJob::dispatch($video1FullPath, $video2FullPath);
        ProcessVideosJob::dispatch($videoUrl1, $videoUrl2, $videoUrl3, $videoUrl4);

        return response()->json([
            'status' => true,
            'message' => 'Videos uploaded. Processing started.',
        ]);
    }
}
