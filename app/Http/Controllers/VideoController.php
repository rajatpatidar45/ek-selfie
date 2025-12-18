<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessVideosJob;
use Illuminate\Support\Facades\Validator;
use App\Models\Video;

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

    public function indexAction()
    {
        $videos = Video::all();
        return view('video.indexAction', compact('videos'));
    }

    public function checkWebmSupport()
    {
        return response()->json([
            'status' => true,
            'message' => 'WebM is available',
            'data' => [
                ['file_name' => 'merged_1765970111_bqbkvh.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038357/merged_1765970111_bqbkvh.webm'],
                ['file_name' => 'merged_1765970820_vywacb.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038336/merged_1765970820_vywacb.webm'],
                ['file_name' => 'merged_1765975839_xy4rje.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038309/merged_1765975839_xy4rje.webm'],
                ['file_name' => 'merged_1765977632_alb10l.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038262/merged_1765977632_alb10l.webm'],
                ['file_name' => 'merged_1765976972_yu7cvt.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038251/merged_1765976972_yu7cvt.webm'],
                ['file_name' => 'merged_1765978406_idzbvz.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038233/merged_1765978406_idzbvz.webm'],
                ['file_name' => 'merged_1765374022_g7fwpm.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038217/merged_1765374022_g7fwpm.webm'],
                ['file_name' => 'merged_1765969876_lfn1z8.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038723/merged_1765969876_lfn1z8.webm'],
                ['file_name' => 'merged_1765968572_ny3we2.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038737/merged_1765968572_ny3we2.webm'],
                ['file_name' => 'merged_1765967576_ugu1pq.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038771/merged_1765967576_ugu1pq.webm'],
            ]
        ]);
    }
}
