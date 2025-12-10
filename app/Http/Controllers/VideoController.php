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
        $validator = Validator::make($request->all(), [
            'video1' => 'required|file',
            'video2' => 'required|file',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $storagePath = storage_path('app');
        $processingDir = $storagePath . '/processing';

        // Ensure processing folder exists
        if (!file_exists($processingDir)) {
            mkdir($processingDir, 0777, true);
        }

        // Move uploaded videos to processing folder
        $video1FullPath = $processingDir . '/vid1_' . uniqid() . '.' . $request->file('video1')->getClientOriginalExtension();
        $video2FullPath = $processingDir . '/vid2_' . uniqid() . '.' . $request->file('video2')->getClientOriginalExtension();

        $request->file('video1')->move($processingDir, basename($video1FullPath));
        $request->file('video2')->move($processingDir, basename($video2FullPath));

        // Dispatch background job
        ProcessVideosJob::dispatch($video1FullPath, $video2FullPath);

        return response()->json([
            'status' => true,
            'message' => 'Videos uploaded. Processing started.',
        ]);
    }
}
