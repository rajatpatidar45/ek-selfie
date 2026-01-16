<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;
use App\Jobs\ProcessVideosJob;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Media;
use Carbon\Traits\Timestamp;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\MediaAsset;
use App\Services\MediaService;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use ProtoneMedia\LaravelFFMpeg\Filesystem\Media as FFMpegMedia;
use FFMpeg\Format\Video\X264;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function index()
    {
        return view('video.index');
    }

    // public function getVideos(Request $request, MediaService $mediaService)
    // {
    //     Log::info('before validation inside video controller\'s getVideos method');
    //     $validator = Validator::make($request->all(), [
    //         'player1' => 'required|string',
    //         'position1' => 'required|integer',
    //         'player2' => 'nullable|string',
    //         'position2' => 'nullable|integer',
    //         'player3' => 'nullable|string',
    //         'position3' => 'nullable|integer',
    //         'player4' => 'nullable|string',
    //         'position4' => 'nullable|integer',
    //     ]);
    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Validation error',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }
    //     Log::info('after validation inside video controller\'s getVideos method');

    //     $videoUrl1 = null;
    //     $videoUrl2 = null;
    //     $videoUrl3 = null;
    //     $videoUrl4 = null;

    //     if ($request->filled('player1') && $request->filled('position1')) {
    //         $videoUrl1 = Video::where('name', $request->input('player1'))
    //             ->where('position', $request->input('position1'))
    //             ->value('url');
    //     }
    //     if ($request->filled('player2') && $request->filled('position2')) {
    //         $videoUrl2 = Video::where('name', $request->input('player2'))
    //             ->where('position', $request->input('position2'))
    //             ->value('url');
    //     }
    //     if ($request->filled('player3') && $request->filled('position3')) {
    //         $videoUrl3 = Video::where('name', $request->input('player3'))
    //             ->where('position', $request->input('position3'))
    //             ->value('url');
    //     }
    //     if ($request->filled('player4') && $request->filled('position4')) {
    //         $videoUrl4 = Video::where('name', $request->input('player4'))
    //             ->where('position', $request->input('position4'))
    //             ->value('url');
    //     }
    //     Log::info('Video URLs:', [
    //         'videoUrl1' => $videoUrl1,
    //         'videoUrl2' => $videoUrl2,
    //         'videoUrl3' => $videoUrl3,
    //         'videoUrl4' => $videoUrl4,
    //     ]);
    //     // for inserting
    //     $id = Artist::where('name', $request->player1)->value('id');
    //     $players = [['id' => $id, 'name' => $request->player1, 'position' => $request->position1]];
    //     $name = $request->player1 . '_' . $request->position1;
    //     $assets[] = [
    //         'locale' => 'en',
    //         'webm' => $videoUrl1,
    //         'mp4' => null,
    //     ];

    //     if ($request->filled('player2') && $request->filled('position2')) {
    //         $id = Artist::where('name', $request->player2)->value('id');
    //         $name .= '_' . $request->player2 . '_' . $request->position2;
    //         $players[] = ['id' => $id, 'name' => $request->player2, 'position' => $request->position2];
    //     }
    //     if ($request->filled('player3') && $request->filled('position3')) {
    //         $id = Artist::where('name', $request->player3)->value('id');
    //         $name .= '_' . $request->player3 . '_' . $request->position3;
    //         $players[] = ['id' => $id, 'name' => $request->player3, 'position' => $request->position3];
    //     }
    //     if ($request->filled('player4') && $request->filled('position4')) {
    //         $id = Artist::where('name', $request->player4)->value('id');
    //         $name .= '_' . $request->player4 . '_' . $request->position4;
    //         $players[] = ['id' => $id, 'name' => $request->player4, 'position' => $request->position4];
    //     }

    //     $media = $mediaService->store([
    //         'media' => [
    //             'name' => $name,
    //             'players' => 'required|array',
    //             'overlay_image' => null,
    //             'capture_second' => $request->capture_second ?? 0,
    //             'camera_type' => $request->camera_type ?? 'portrait',
    //             'is_active' => $request->is_active ?? true,
    //             'hand_type' => $request->hand_type ?? null
    //         ],
    //         // 'assets' => $assets,
    //         'players' => $players,
    //     ]);

    //     $jobId = (string) Str::uuid();
    //     ProcessVideosJob::dispatch($videoUrl1, $videoUrl2, $videoUrl3, $videoUrl4, $jobId, $media->id);

    //     $video = null;
    //     $start = time();
    //     $timeout = 300;
    //     set_time_limit(300);

    //     while (!$video) {
    //         // $video = ConvertedVideo::where('job_id', $jobId)->first();
    //         $video = MediaAsset::where('job_id', $jobId)->first();

    //         if ($video) {
    //             break;
    //         }

    //         if (time() - $start > $timeout) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Processing timeout',
    //             ], 504);
    //         }

    //         sleep(5); // wait 5 seconds before checking again
    //     }

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Video processed successfully',
    //         'video' => $video,
    //     ]);
    // }

    public function getVideos(Request $request, MediaService $mediaService)
    {
        Log::info('getVideos request received', $request->all());
        $validator = Validator::make($request->all(), [
            'player1' => 'required|integer',
            'position1' => 'required|integer',
            'player2' => 'nullable|integer',
            'position2' => 'nullable|integer',
            'player3' => 'nullable|integer',
            'position3' => 'nullable|integer',
            'player4' => 'nullable|integer',
            'position4' => 'nullable|integer',
            'capture_second' => 'nullable|integer',
            'camera_type' => 'nullable|string',
            'hand_type' => 'required_if:camera_type,selfie|in:left,right',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }
        $cameraType = $request->camera_type ?? 'portrait';
        $handType = $request->hand_type;

        $positionOverride = null;
        // Position override only applies for selfie mode (handedness)
        if ($cameraType === 'selfie' && $handType) {
            $positionOverride = $handType === 'left' ? 6 : ($handType === 'right' ? 5 : null);
        }

        $second = $cameraType == 'portrait' ? 11 : 11;
        $screenshotSecond = $request->capture_second ?? $second;
        $screenshotSecond = $screenshotSecond == 0 ? $second : $screenshotSecond;
        $players = [];
        $videoUrls = [];
        $imageUrls = [];
        $nameParts = [];

        for ($i = 1; $i <= 4; $i++) {
            if (!$request->filled("player$i") || !$request->filled("position$i")) {
                continue;
            }

            $playerId = $request->input("player$i");
            $position = $request->input("position$i");
            $position = $positionOverride ?? $position;

            $playerName = Artist::where('id', $playerId)->value('name');
            if (!$playerName) {
                Log::error("Artist not found", ['player_id' => $playerId]);
                return response()->json([
                    'status' => false,
                    'message' => "Artist not found for player id {$playerId}",
                ], 404);
            }

            $playerSlug = Str::slug($playerName, '_');

            $video = Video::where('name', $playerSlug)
                ->where('position', $position)
                ->first(['url', 'image_url']);

            if (!$video || !$video->url) {
                Log::error("Video not found", ['player' => $playerSlug, 'position' => $position]);
                return response()->json([
                    'status' => false,
                    'message' => "Video not found for {$playerSlug} position {$position}",
                ], 404);
            }

            if (empty($video->image_url)) {
                Log::error("Image not found", ['player' => $playerSlug, 'position' => $position]);
                return response()->json([
                    'status' => false,
                    'message' => "Image not found for {$playerSlug} position {$position}",
                ], 404);
            }

            $videoUrls[] = $video->url;
            $imageUrls[] = $video->image_url;
            $nameParts[] = "{$playerSlug}_{$position}";

            $players[] = [
                'id' => $playerId,
                'name' => $playerSlug,
                'position' => $position,
            ];
        }

        if (empty($players)) {
            return response()->json([
                'status' => false,
                'message' => 'No valid players provided',
            ], 422);
        }

        $joinedName = implode('_', $nameParts);
        $media_id = Media::where('name', $joinedName)->value('id');
        if ($media_id) {
            // let  locale = localStorage.getItem('SelectedMedia') || 'en';
            $image = Media::where('id', $media_id)->value('overlay_image');
            if (empty($image)) {
                $overlayPath = $mediaService->mergeOverlayImages($imageUrls);
                if ($overlayPath) {
                    $mediaService->updateMediaScreenshots($media_id, '/storage/' . $overlayPath);
                    $image = '/storage/' . $overlayPath;
                }
            }
            $capture_second = Media::where('id', $media_id)->value('capture_second');
            $webm_media = MediaAsset::where('media_id', $media_id)->whereNotNull('asset_webm')->whereNotNull('asset_mp4')->first();
            $webm_media_without_mp4 = MediaAsset::where('media_id', $media_id)->whereNotNull('asset_webm')->whereNull('asset_mp4')->first();
            if ($webm_media) {
                $webm_media_array = $webm_media->toArray();
                $webm_media_array['overlay_image'] = $image;
                $webm_media_array['capture_second'] = $capture_second;
                return response()->json([
                    'status' => true,
                    'message' => 'Video already processed',
                    'media_id' => $media_id,
                    'video' => $webm_media_array
                ]);
            }
            if ($webm_media_without_mp4) {
                return response()->json([
                    'status' => 'processing_running',
                    'message' => 'Video processing already in progress',
                    'message_2' => 'asset_webm is ready but asset_mp4 is not ready',
                    'media_id' => $media_id,
                ]);
            }
            return response()->json([
                'status' => 'processing_running',
                'message' => 'Video processing already in progress',
                'media_id' => $media_id,
            ]);
        }

        $media = $mediaService->store([
            'media' => [
                'name' => $joinedName,
                'overlay_image' => null,
                'capture_second' => $screenshotSecond,
                'camera_type' => $request->camera_type ?? 'portrait',
                'is_active' => true,
                'hand_type' => $request->hand_type ?? null,
            ],
            'players' => $players,
        ]);

        $overlayPath = $mediaService->mergeOverlayImages($imageUrls);
        if ($overlayPath) {
            $mediaService->updateMediaScreenshots($media->id, '/storage/' . $overlayPath);
        }

        $jobId = (string) Str::uuid();

        ProcessVideosJob::dispatch(
            $videoUrls[0] ?? null,
            $videoUrls[1] ?? null,
            $videoUrls[2] ?? null,
            $videoUrls[3] ?? null,
            $jobId,
            $media->id,
            $screenshotSecond
        );

        return response()->json([
            'status' => 'processing_started',
            'message' => 'Video processing started',
            'job_id' => $jobId,
            'media_id' => $media->id,
        ]);
    }

    public function indexAction()
    {
        $videos = Video::all();
        return view('video.indexAction', compact('videos'));
    }

    public function checkWebmSupport()
    {
        $assets = MediaAsset::whereNotNull('asset_webm')
            ->whereNull('asset_mp4')
            ->orderBy('id')
            ->paginate(100);
            
        $assets->getCollection()->transform(function ($asset) {
                // Return fully-qualified URL for the stored WebM asset
                if ($asset->asset_webm) {
                    $asset->asset_webm = config('app.url') . Storage::url($asset->asset_webm);
                }
                return $asset;
            });

        if ($assets->count() === 0) {
            return response()->json([
                'success' => true,
                'status' => 'all_mp4_ready',
                'data' => []
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => 'mp4_not_ready',
            'count' => $assets->count(),
            'data' => $assets->items()
        ]);

        // return response()->json([
        //     'status' => true,
        //     'message' => 'WebM is available',
        //     'data' => [
        //         ['file_name' => 'merged_1765970111_bqbkvh.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038357/merged_1765970111_bqbkvh.webm'],
        //         ['file_name' => 'merged_1765970820_vywacb.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038336/merged_1765970820_vywacb.webm'],
        //         ['file_name' => 'merged_1765975839_xy4rje.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038309/merged_1765975839_xy4rje.webm'],
        //         ['file_name' => 'merged_1765977632_alb10l.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038262/merged_1765977632_alb10l.webm'],
        //         ['file_name' => 'merged_1765976972_yu7cvt.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038251/merged_1765976972_yu7cvt.webm'],
        //         ['file_name' => 'merged_1765978406_idzbvz.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038233/merged_1765978406_idzbvz.webm'],
        //         ['file_name' => 'merged_1765374022_g7fwpm.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038217/merged_1765374022_g7fwpm.webm'],
        //         ['file_name' => 'merged_1765969876_lfn1z8.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038723/merged_1765969876_lfn1z8.webm'],
        //         ['file_name' => 'merged_1765968572_ny3we2.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038737/merged_1765968572_ny3we2.webm'],
        //         ['file_name' => 'merged_1765967576_ugu1pq.webm', 'url' => 'https://res.cloudinary.com/dcvgx1mfr/video/upload/v1766038771/merged_1765967576_ugu1pq.webm'],
        //     ]
        // ]);
    }

    public function mp4Callback(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:media_assets,id',
            'asset_mp4' => 'required|file|mimetypes:video/mp4',
            'locale' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $asset = MediaAsset::find($request->id);

        // Idempotency check (VERY important)
        if ($asset->asset_mp4 !== null && $asset->asset_mp4 !== '') {
            return response()->json([
                'success' => true,
                'message' => 'MP4 already exists for this asset'
            ]);
        }

        // ✅ Store MP4 file
        $path = $request->file('asset_mp4')->store(
            'videos/mp4',
            'public'
        );

        $asset->update([
            'asset_mp4' => $path,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'MP4 path updated successfully'
        ]);
    }

    // public function mp4Callback(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'id'        => 'required|exists:media_assets,id',
    //         'asset_mp4' => 'required|file|mimetypes:video/mp4',
    //         'locale'    => 'required|string',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Validation error',
    //             'errors'  => $validator->errors()
    //         ], 422);
    //     }

    //     $asset = MediaAsset::find($request->id);

    //     // ✅ Idempotency check
    //     if (!empty($asset->asset_mp4)) {
    //         return response()->json([
    //             'success' => true,
    //             'message' => 'MP4 already exists for this asset'
    //         ]);
    //     }

    //     // ✅ Store uploaded base MP4
    //     $basePath = $request->file('asset_mp4')->store(
    //         'videos/mp4',
    //         'public'
    //     );

    //     $asset->update([
    //         'asset_mp4' => $basePath,
    //     ]);

    //     Log::info('Base MP4 stored', ['path' => $basePath]);

    //     // --------------------------------------------------
    //     // Language overlays (ALL HEVC WITH ALPHA)
    //     // --------------------------------------------------


    //     $languageDir = 'videos/languages';

    //     // ✅ Fail if folder missing or empty
    //     $files = Storage::disk('public')->files($languageDir);

    //     if (empty($files)) {
    //         Log::error('No language videos found', [
    //             'path' => $languageDir,
    //         ]);

    //         return response()->json([
    //             'success' => false,
    //             'message' => 'No language videos found on server'
    //         ], 500);
    //     }

    //     // ✅ Explicit language mapping (important)
    //     $languageVideos = [
    //         'en' => "{$languageDir}/en.mp4",
    //         'fr' => "{$languageDir}/fr.mp4",
    //         'nl' => "{$languageDir}/nl.mp4",
    //     ];

    //     foreach ($languageVideos as $locale => $langPath) {

    //         // Skip missing language file
    //         if (!Storage::disk('public')->exists($langPath)) {
    //             Log::warning('Language video missing, skipping', [
    //                 'locale' => $locale,
    //                 'path'   => $langPath,
    //             ]);
    //             continue;
    //         }

    //         $outputName = "overlay_{$locale}_" . time() . "_" . uniqid() . ".mp4";

    //         Log::info('Creating language overlay', [
    //             'locale' => $locale,
    //             'base'   => $basePath,
    //             'lang'   => $langPath,
    //         ]);

    //         $media = FFMpeg::open([
    //             "public/{$basePath}",
    //             "public/{$langPath}",
    //         ]);

    //         $filters = "[0:v][1:v]overlay=0:0:shortest=1,format=yuva420p[v]";

    //         $media->filters()->custom(
    //             '[0:v][1:v]overlay=0:0:shortest=1,format=yuva420p',
    //             ['0:v', '1:v'],
    //             'v'
    //         );

    //         $output = FFMpegMedia::make(
    //             'public',
    //             "videos/mp4/{$outputName}"
    //         );

    //         $media->export()
    //             ->addFormatOutputMapping(
    //                 $this->hevcAlphaFormat(),
    //                 $output,
    //                 ['[v]']
    //             )
    //             ->save();

    //         Log::info('Overlay created', [
    //             'locale' => $locale,
    //             'file'   => "videos/mp4/{$outputName}",
    //         ]);
    //     }

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'MP4 uploaded and language overlays generated'
    //     ]);
    // }

    // private function hevcAlphaFormat()
    // {
    //     $format = new X264(); // container helper ONLY
    //     $format->setKiloBitrate(0);

    //     $format->setAdditionalParameters([
    //         '-c:v',
    //         'libx265',
    //         '-tag:v',
    //         'hvc1',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '28',
    //         '-preset',
    //         'medium',
    //         '-an',
    //     ]);

    //     return $format;
    // }
}
