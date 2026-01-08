<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use FFMpeg\Format\Video\WebM;
use ProtoneMedia\LaravelFFMpeg\Filesystem\MediaCollection;
use ProtoneMedia\LaravelFFMpeg\Filesystem\Media;
use FFMpeg\Format\Video\ProRes;
use FFMpeg\Format\Video\DefaultVideo;
use FFMpeg\Format\Video\Ogg; // as a dummy base for MOV override
use Symfony\Component\Process\Process;
use App\Models\ConvertedVideo;
use App\Services\MediaService;
use Illuminate\Support\Facades\Storage;

class ProcessVideosJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $video1Path;
    public $video2Path;
    public $video3Path;
    public $video4Path;
    public $jobId;
    public $mediaId;
    public $screenshotSecond;

    // Unlimited timeout for long ffmpeg
    public $timeout = 1800;
    public $tries = 1;

    public function __construct($video1Path, $video2Path, $video3Path, $video4Path, $jobId, $mediaId, $screenshotSecond)
    {
        $this->video1Path = $video1Path;
        $this->video2Path = $video2Path;
        $this->video3Path = $video3Path;
        $this->video4Path = $video4Path;
        $this->jobId = $jobId;
        $this->mediaId = $mediaId;
        $this->screenshotSecond = $screenshotSecond;
    }

    //hevc project code (with system sdk through postman)
    // public function handle()
    // {
    //     // FFmpeg absolute path
    //     $FFMPEG = "C:\\Users\\Admin\\AppData\\Local\\Microsoft\\WinGet\\Packages\\Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe\\ffmpeg-8.0-full_build\\bin\\ffmpeg.exe";

    //     Log::info("Job Started. Files:", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //         'ffmpeg_path' => $FFMPEG
    //     ]);

    //     $storagePath = storage_path('app');
    //     $outputDir = $storagePath . '/videos';

    //     if (!file_exists($outputDir)) {
    //         mkdir($outputDir, 0777, true);
    //     }

    //     $timestamp = time();
    //     $finalWebm = $outputDir . "/merged_{$timestamp}.webm";

    //     /**
    //      * OVERLAY TRANSPARENT VIDEO ON TOP OF ANOTHER
    //      * ---------------------------------------------------------
    //      * [0:v] = video1  (background)
    //      * [1:v] = video2  (overlay with alpha)
    //      */

    //     // $overlayCmd =
    //     //     "\"$FFMPEG\" -y -i \"{$this->video1Path}\" -i \"{$this->video2Path}\" " .
    //     //     "-filter_complex \"[1:v]format=rgba[ov];[0:v][ov]overlay=0:0:format=auto\" " .
    //     //     "-c:v libvpx-vp9 -pix_fmt yuva420p \"$finalWebm\"";

    //     $overlayCmd = "\"$FFMPEG\" -y -i \"$this->video1Path\" -i \"$this->video2Path\" "
    //         . "-filter_complex \"[0:v][1:v]overlay=0:0:format=auto\" "
    //         . "-c:v vp9 -pix_fmt yuva420p \"$finalWebm\"";

    //     Log::info("Running overlay merge command", ['cmd' => $overlayCmd]);

    //     exec($overlayCmd . " 2>&1", $overlayOutput, $overlayReturn);

    //     Log::info("Overlay merge output", [
    //         'output' => $overlayOutput,
    //         'return' => $overlayReturn
    //     ]);

    //     if ($overlayReturn !== 0) {
    //         Log::error("Overlay merge failed", ["return" => $overlayReturn]);
    //         return;
    //     }

    //     // Cleanup temp videos
    //     @unlink($this->video1Path);
    //     @unlink($this->video2Path);

    //     Log::info("Cleanup done. Job Finished.", [
    //         "final_file" => $finalWebm
    //     ]);
    // }

    // public function handle()
    // {
    //     // FFmpeg absolute path
    //     $FFMPEG = "C:\\Users\\Admin\\AppData\\Local\\Microsoft\\WinGet\\Packages\\Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe\\ffmpeg-8.0-full_build\\bin\\ffmpeg.exe";
    //     // $FFMPEG = "/usr/bin/ffmpeg";

    //     Log::info("Job Started. Files:", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //         'ffmpeg_path' => $FFMPEG
    //     ]);

    //     // $storagePath = storage_path('app');
    //     // $outputDir = $storagePath . '/videos';
    //     // $outputDir = public_path('videos');

    //     // if (!file_exists($outputDir)) {
    //     //     mkdir($outputDir, 0775, true);
    //     // }

    //     $outputDir = storage_path('app/public/videos');
    //     if (!is_dir($outputDir)) {
    //         mkdir($outputDir, 0775, true);
    //     }

    //     $timestamp = time();
    //     $finalWebm = $outputDir . "/merged_{$timestamp}.webm";

    //     /**
    //      * OVERLAY TRANSPARENT VIDEO ON TOP OF ANOTHER
    //      * ---------------------------------------------------------
    //      * [0:v] = video1  (background)
    //      * [1:v] = video2  (overlay with alpha)
    //      */

    //     // $overlayCmd =
    //     //     "\"$FFMPEG\" -y -i \"{$this->video1Path}\" -i \"{$this->video2Path}\" " .
    //     //     "-filter_complex \"[1:v]format=rgba[ov];[0:v][ov]overlay=0:0:format=auto\" " .
    //     //     "-c:v libvpx-vp9 -pix_fmt yuva420p \"$finalWebm\"";

    //     $overlayCmd = "\"$FFMPEG\" -y -i \"$this->video1Path\" -i \"$this->video2Path\" "
    //         . "-filter_complex \"[0:v][1:v]overlay=0:0:format=auto\" "
    //         . "-c:v vp9 -pix_fmt yuva420p \"$finalWebm\"";

    //     Log::info("Running overlay merge command", ['cmd' => $overlayCmd]);

    //     exec($overlayCmd . " 2>&1", $overlayOutput, $overlayReturn);

    //     Log::info("Overlay merge output", [
    //         'output' => $overlayOutput,
    //         'return' => $overlayReturn
    //     ]);

    //     if ($overlayReturn !== 0) {
    //         Log::error("Overlay merge failed", ["return" => $overlayReturn]);
    //         return;
    //     }

    //     // Cleanup temp videos
    //     @unlink($this->video1Path);
    //     @unlink($this->video2Path);

    //     Log::info("Cleanup done. Job Finished.", [
    //         "final_file" => $finalWebm
    //     ]);
    // }

    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $outputPath = storage_path('app/public/videos');
    //     if (!file_exists($outputPath)) {
    //         mkdir($outputPath, 0775, true);
    //     }

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     // VP9 format
    //     $format = new WebM;
    //     $format->setKiloBitrate(1500);

    //     // 👉 Create required MediaCollection
    //     $collection = new MediaCollection();
    //     $collection->add($this->video1Path);
    //     $collection->add($this->video2Path);

    //     // 👉 Open in advanced mode
    //     $media = FFMpeg::fromDisk('local')->openAdvanced($collection);

    //     // 👉 Apply overlay
    //     $media->filters()->custom(
    //         "[0:v][1:v]overlay=0:0:format=auto",
    //         null,
    //         "[v]"
    //     );

    //     // 👉 Map the output
    //     $media->map(["[v]"])
    //         ->export()
    //         ->toDisk('public')
    //         ->inFormat($format)
    //         ->save("videos/$finalWebm");

    //     Log::info("Job Finished", [
    //         'file' => "storage/videos/$finalWebm",
    //     ]);

    //     @unlink($this->video1Path);
    //     @unlink($this->video2Path);
    // }

    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $outputPath = storage_path('app/public/videos');
    //     if (!file_exists($outputPath)) {
    //         mkdir($outputPath, 0775, true);
    //     }

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     // Create MediaCollection
    //     $collection = new MediaCollection();
    //     $collection->add($this->video1Path);
    //     $collection->add($this->video2Path);

    //     // Open videos
    //     $media = FFMpeg::fromDisk('local')->openAdvanced($collection);

    //     // Overlay: video1 over video2
    //     $media->filters()->custom(
    //         "[0:v][1:v]overlay=0:0:format=auto,format=yuva420p[v]",
    //         null,
    //         "[v]"
    //     );

    //     // Export
    //     // $media->map(['[v]'])
    //     // $media->map('[v]', 'v', 'video')
    //     // $media->map([
    //     //     [
    //     //         'stream' => '[v]',
    //     //         'name'   => 'v',
    //     //         'type'   => 'video'
    //     //     ]
    //     // ])
    //     // $media->map(
    //     //     [
    //     //         [
    //     //             'stream' => '[v]',
    //     //             'name'   => 'v',
    //     //             'type'   => 'video'
    //     //         ]
    //     //     ],
    //     //     [],
    //     //     []
    //     // )
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0); // VP9 CRF mode
    //     $format->setAudioCodec("none"); // no audio

    //     $media->map(['[v]'], $format, "videos/$finalWebm")
    //         ->export()
    //         ->toDisk('public')
    //         ->withAdditionalParameters([
    //             '-c:v',
    //             'libvpx-vp9',
    //             '-pix_fmt',
    //             'yuva420p',   // <-- KEY for alpha
    //             '-crf',
    //             '32',
    //             '-b:v',
    //             '0'
    //         ])
    //         ->save("videos/$finalWebm");

    //     Log::info("Job Finished", [
    //         'file' => "storage/videos/$finalWebm",
    //     ]);

    //     @unlink($this->video1Path);
    //     @unlink($this->video2Path);
    // }

    // //merging and converting in webM together with package sdk
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     // Create WebM format and configure VP9, alpha, CRF, disable audio
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0);          // VP9 CRF mode
    //     $format->setAdditionalParameters([
    //         '-an',                           // disable audio
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',          // preserve alpha
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0'
    //     ]);

    //     $media = FFMpeg::openUrl([
    //         $this->video1Path,
    //         $this->video2Path,
    //     ]);

    //     // Apply overlay filter
    //     $media->filters()->custom('[0:v][1:v]overlay=0:0:format=auto,format=yuva420p', null, '[v]');

    //     // Prepare output Media object
    //     $output = Media::make('public', "videos/$finalWebm");

    //     // Export
    //     $media->export()
    //         ->addFormatOutputMapping(
    //             $format,      // FormatInterface
    //             $output,      // Output Media
    //             ['[v]']       // Input labels
    //         )
    //         ->save();

    //     Log::info("Job Finished", [
    //         'file' => "storage/videos/$finalWebm",
    //     ]);
    // }

    //for static video urls
    // public function handle()
    // {
    //     $startTime = microtime(true);
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //         'video3' => $this->video3Path,
    //         'video4' => $this->video4Path,
    //     ]);

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     // WebM VP9 with alpha
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0); // CRF mode
    //     $format->setAdditionalParameters([
    //         '-an',               // no audio
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0',
    //         '-cpu-used', //for high speed, low quality
    //         '4', //for high speed, low quality
    //         '-row-mt', //for high speed, low quality
    //         '1', //for high speed, low quality
    //         '-threads', //for high speed, low quality
    //         '4' //for high speed, low quality
    //     ]);

    //     // Open all 4 URLs
    //     $media = FFMpeg::openUrl([
    //         $this->video1Path, // [0:v] bottom
    //         $this->video2Path, // [1:v]
    //         $this->video3Path, // [2:v]
    //         $this->video4Path, // [3:v] top
    //     ]);

    //     $media->filters()->custom(
    //         // Normalize inputs
    //         '[0:v]format=rgba[base];' .
    //             '[1:v]format=rgba[v1];' .
    //             '[2:v]format=rgba[v2];' .
    //             '[3:v]format=rgba[v3];' .

    //             // Overlay chain
    //             '[base][v1]overlay=0:0[o1];' .
    //             '[o1][v2]overlay=0:0[o2];' .
    //             '[o2][v3]overlay=0:0,format=yuva420p',
    //         null,
    //         '[v]'
    //     );

    //     // //if all 4 videos do not have same height width then use it:
    //     // $media->filters()->custom(
    //     //     // Normalize inputs
    //     //     '[0:v]format=rgba,scale=iw:ih[base];' .
    //     //         '[1:v]format=rgba,scale=iw:ih[v1];' .
    //     //         '[2:v]format=rgba,scale=iw:ih[v2];' .
    //     //         '[3:v]format=rgba,scale=iw:ih[v3];' .

    //     //         // Overlay chain
    //     //         '[base][v1]overlay=0:0[o1];' .
    //     //         '[o1][v2]overlay=0:0[o2];' .
    //     //         '[o2][v3]overlay=0:0,format=yuva420p',
    //     //     null,
    //     //     '[v]'
    //     // );

    //     // Output file
    //     $output = Media::make('public', "videos/$finalWebm");

    //     // Export
    //     $media->export()
    //         ->addFormatOutputMapping(
    //             $format,
    //             $output,
    //             ['[v]']
    //         )
    //         ->save();

    //     $duration = round(microtime(true) - $startTime, 2);
    //     Log::info("Job Finished", [
    //         'file' => "storage/videos/$finalWebm",
    //         'duration_seconds' => $duration,
    //     ]);
    // }

    // public function handle(MediaService $mediaService)
    // {
    //     $startTime = microtime(true);

    //     // Collect non-empty videos (order preserved)
    //     $videos = array_values(array_filter([
    //         $this->video1Path,
    //         $this->video2Path,
    //         $this->video3Path,
    //         $this->video4Path,
    //     ]));

    //     if (count($videos) === 0) {
    //         Log::warning('Video not available');
    //         return;
    //     }

    //     Log::info('Job Started', [
    //         'videos' => $videos,
    //         'count'  => count($videos),
    //     ]);

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     // WebM VP9 with alpha
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0); // CRF mode
    //     $format->setAdditionalParameters([
    //         '-an',
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0',
    //         '-cpu-used',
    //         '4',
    //         '-row-mt',
    //         '1',
    //         '-threads',
    //         '4',
    //     ]);

    //     if (count($videos) === 1) {

    //         FFMpeg::openUrl($videos[0])
    //             ->export()
    //             ->toDisk('public')
    //             ->inFormat($format)
    //             ->save("videos/$finalWebm");
    //     } else {
    //         $media = FFMpeg::openUrl($videos);

    //         // Build filter dynamically
    //         $filters = '';
    //         foreach ($videos as $index => $video) {
    //             $filters .= "[{$index}:v]format=rgba[v{$index}];";
    //         }

    //         // Overlay chain
    //         $filters .= "[v0][v1]overlay=0:0[o1];";

    //         for ($i = 2; $i < count($videos); $i++) {
    //             $prev = "o" . ($i - 1);
    //             $curr = "v{$i}";
    //             $next = "o{$i}";
    //             $filters .= "[{$prev}][{$curr}]overlay=0:0[{$next}];";
    //         }

    //         $lastOutput = 'o' . (count($videos) - 1);
    //         $filters .= "[{$lastOutput}]format=yuva420p";

    //         $media->filters()->custom($filters, null, '[v]');

    //         $output = \ProtoneMedia\LaravelFFMpeg\Filesystem\Media::make(
    //             'public',
    //             "videos/$finalWebm"
    //         );

    //         $media->export()
    //             ->addFormatOutputMapping($format, $output, ['[v]'])
    //             ->save();
    //     }

    //     $duration = round(microtime(true) - $startTime, 2);

    //     Log::info('Job Finished', [
    //         'file' => "storage/videos/$finalWebm",
    //         'duration_seconds' => $duration,
    //     ]);

    //     // ConvertedVideo::create([
    //     //     'job_id' => $this->jobId,
    //     //     'webm_file_path' => "videos/$finalWebm"
    //     // ]);
    //     $mediaService->updateVideos([
    //         [
    //             'job_id'   => $this->jobId,
    //             'media_id' => $this->mediaId,
    //             'locale'   => 'en',
    //             'webm'     => "videos/$finalWebm",
    //             'mp4'      => null,
    //         ]
    //     ]);
    // }

    // public function handle(MediaService $mediaService)
    // {
    //     $startTime = microtime(true);

    //     // Collect non-empty videos (order preserved)
    //     $videos = array_values(array_filter([
    //         $this->video1Path,
    //         $this->video2Path,
    //         $this->video3Path,
    //         $this->video4Path,
    //     ]));

    //     if (count($videos) === 0) {
    //         Log::warning('Video not available');
    //         return;
    //     }

    //     Log::info('Job Started', [
    //         'videos' => $videos,
    //         'count'  => count($videos),
    //     ]);

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";
    //     $videoPath  = "videos/$finalWebm";

    //     // WebM VP9 with alpha
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0); // CRF mode
    //     $format->setAdditionalParameters([
    //         '-an',
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0',
    //         '-cpu-used',
    //         '4',
    //         '-row-mt',
    //         '1',
    //         '-threads',
    //         '4',
    //     ]);

    //     if (count($videos) === 1) {

    //         FFMpeg::openUrl($videos[0])
    //             ->export()
    //             ->toDisk('public')
    //             ->inFormat($format)
    //             ->save($videoPath);
    //     } else {
    //         $media = FFMpeg::openUrl($videos);

    //         // Build filter dynamically
    //         $filters = '';
    //         foreach ($videos as $index => $video) {
    //             $filters .= "[{$index}:v]format=rgba[v{$index}];";
    //         }

    //         // Overlay chain
    //         $filters .= "[v0][v1]overlay=0:0[o1];";

    //         for ($i = 2; $i < count($videos); $i++) {
    //             $prev = "o" . ($i - 1);
    //             $curr = "v{$i}";
    //             $next = "o{$i}";
    //             $filters .= "[{$prev}][{$curr}]overlay=0:0[{$next}];";
    //         }

    //         $lastOutput = 'o' . (count($videos) - 1);
    //         $filters .= "[{$lastOutput}]format=yuva420p";

    //         $media->filters()->custom($filters, null, '[v]');

    //         $output = \ProtoneMedia\LaravelFFMpeg\Filesystem\Media::make(
    //             'public',
    //             $videoPath
    //         );

    //         $media->export()
    //             ->addFormatOutputMapping($format, $output, ['[v]'])
    //             ->save();
    //     }

    //     $duration = round(microtime(true) - $startTime, 2);

    //     Log::info('Job Finished', [
    //         'file' => "storage/videos/$finalWebm",
    //         'duration_seconds' => $duration,
    //     ]);

    //     // ConvertedVideo::create([
    //     //     'job_id' => $this->jobId,
    //     //     'webm_file_path' => "videos/$finalWebm"
    //     // ]);
    //     $mediaService->updateVideos([
    //         [
    //             'job_id'   => $this->jobId,
    //             'media_id' => $this->mediaId,
    //             'locale'   => 'en',
    //             'webm'     => $videoPath,
    //             'mp4'      => null,
    //         ]
    //     ]);
    // }

    //for cloudinary url , video and snapshot both
    // public function handle(MediaService $mediaService)
    // {
    //     Log::info('we are inside the job now');
    //     $startTime = microtime(true);

    //     // Collect non-empty videos (order preserved)
    //     $videos = array_values(array_filter([
    //         $this->video1Path,
    //         $this->video2Path,
    //         $this->video3Path,
    //         $this->video4Path,
    //     ]));

    //     if (count($videos) === 0) {
    //         Log::warning('Video not available');
    //         return;
    //     }

    //     Log::info('Job Started', [
    //         'videos' => $videos,
    //         'count'  => count($videos),
    //     ]);

    //     $timestamp = time();
    //     $finalMov  = "merged_{$timestamp}.mov";              // added: intermediate MOV for snapshot + alpha
    //     $movPath   = "videos/$finalMov";                     // added
    //     $finalWebm = "merged_{$timestamp}.webm";
    //     $videoPath = "videos/$finalWebm";
    //     $snapshotPath = "snapshots/snap_{$timestamp}.png";   // added: transparent snapshot path

    //     $movFormat = new \FFMpeg\Format\Video\X264();         // added
    //     $movFormat->setAdditionalParameters([                // added
    //         '-c:v',
    //         'prores_ks',
    //         '-profile:v',
    //         '4444',
    //         '-pix_fmt',
    //         'yuva444p10le',
    //         '-an',
    //     ]);

    //     // WebM VP9 with alpha
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0); // CRF mode
    //     $format->setAdditionalParameters([
    //         '-an',
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0',
    //         '-cpu-used',
    //         '4',
    //         '-row-mt',
    //         '1',
    //         '-threads',
    //         '4',
    //     ]);

    //     if (count($videos) === 1) {

    //         FFMpeg::openUrl($videos[0])
    //             ->export()
    //             ->toDisk('public')
    //             ->inFormat($movFormat)                        // changed: was WebM, now MOV
    //             ->save($movPath);                             // changed
    //     } else {

    //         $media = FFMpeg::openUrl($videos);

    //         // Build filter dynamically
    //         $filters = '';
    //         foreach ($videos as $index => $video) {
    //             $filters .= "[{$index}:v]format=rgba[v{$index}];";
    //         }

    //         // Overlay chain
    //         $filters .= "[v0][v1]overlay=0:0[o1];";

    //         for ($i = 2; $i < count($videos); $i++) {
    //             $prev = "o" . ($i - 1);
    //             $curr = "v{$i}";
    //             $next = "o{$i}";
    //             $filters .= "[{$prev}][{$curr}]overlay=0:0[{$next}];";
    //         }

    //         $lastOutput = 'o' . (count($videos) - 1);
    //         $filters .= "[{$lastOutput}]format=rgba";   // fixed: removed [v]

    //         $media->filters()->custom($filters, null, '[v]');

    //         $output = \ProtoneMedia\LaravelFFMpeg\Filesystem\Media::make(
    //             'public',
    //             $movPath                                     // changed: output MOV instead of WebM
    //         );

    //         $media->export()
    //             ->addFormatOutputMapping($movFormat, $output, ['[v]']) // changed
    //             ->save();
    //     }

    //     FFMpeg::fromDisk('public')                            // added
    //         ->open($movPath)                                  // added
    //         ->getFrameFromSeconds($this->screenshotSecond  ?? 7)  // added
    //         ->export()
    //         ->toDisk('public')
    //         ->save($snapshotPath);                            // added

    //     FFMpeg::fromDisk('public')                            // added
    //         ->open($movPath)                                  // added
    //         ->export()
    //         ->toDisk('public')
    //         ->inFormat($format)
    //         ->save($videoPath);                               // added

    //     $duration = round(microtime(true) - $startTime, 2);

    //     Log::info('Job Finished', [
    //         'file' => "storage/videos/$finalWebm",
    //         'duration_seconds' => $duration,
    //     ]);

    //     // ConvertedVideo::create([
    //     //     'job_id' => $this->jobId,
    //     //     'webm_file_path' => "videos/$finalWebm"
    //     // ]);
    //     $mediaService->updateVideos([
    //         [
    //             'job_id'   => $this->jobId,
    //             'media_id' => $this->mediaId,
    //             'locale'   => 'en',
    //             'webm'     => $videoPath,
    //             'mp4'      => null,
    //             'snapshot' => $snapshotPath,                  // added
    //         ]
    //     ]);
    //     // Storage::disk('public')->delete($movPath);         // optional cleanup
    // }

    //for local file path, video and snapshot both
    // public function handle(MediaService $mediaService)
    // {
    //     Log::info('we are inside the job now');
    //     $startTime = microtime(true);

    //     // Collect non-empty videos (order preserved)
    //     $videos = array_values(array_filter([
    //         $this->video1Path,
    //         $this->video2Path,
    //         $this->video3Path,
    //         $this->video4Path,
    //     ]));

    //     if (count($videos) === 0) {
    //         Log::warning('Video not available');
    //         return;
    //     }

    //     Log::info('Job Started', [
    //         'videos' => $videos,
    //         'count'  => count($videos),
    //     ]);

    //     $timestamp = time();
    //     $finalMov  = "merged_{$timestamp}.mov";              // added: intermediate MOV for snapshot + alpha
    //     $movPath   = "videos/$finalMov";                     // added
    //     $finalWebm = "merged_{$timestamp}.webm";
    //     $videoPath = "videos/$finalWebm";
    //     $snapshotPath = "snapshots/snap_{$timestamp}.png";   // added: transparent snapshot path

    //     $movFormat = new \FFMpeg\Format\Video\X264();         // added
    //     $movFormat->setAdditionalParameters([                // added
    //         '-c:v',
    //         'prores_ks',
    //         '-profile:v',
    //         '4444',
    //         '-pix_fmt',
    //         'yuva444p10le',
    //         '-an',
    //     ]);

    //     // WebM VP9 with alpha
    //     $format = new \FFMpeg\Format\Video\WebM();
    //     $format->setKiloBitrate(0); // CRF mode
    //     $format->setAdditionalParameters([
    //         '-an',
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0',
    //         '-cpu-used',
    //         '4',
    //         '-row-mt',
    //         '1',
    //         '-threads',
    //         '4',
    //     ]);

    //     if (count($videos) === 1) {

    //         FFMpeg::fromDisk('public')
    //             ->open($videos[0])
    //             ->export()
    //             ->toDisk('public')
    //             ->inFormat($movFormat)                        // changed: was WebM, now MOV
    //             ->save($movPath);                             // changed
    //     } else {

    //         $media = FFMpeg::fromDisk('public')->open($videos);

    //         // Build filter dynamically
    //         $filters = '';
    //         foreach ($videos as $index => $video) {
    //             $filters .= "[{$index}:v]format=rgba[v{$index}];";
    //         }

    //         // Overlay chain
    //         $filters .= "[v0][v1]overlay=0:0[o1];";

    //         for ($i = 2; $i < count($videos); $i++) {
    //             $prev = "o" . ($i - 1);
    //             $curr = "v{$i}";
    //             $next = "o{$i}";
    //             $filters .= "[{$prev}][{$curr}]overlay=0:0[{$next}];";
    //         }

    //         $lastOutput = 'o' . (count($videos) - 1);
    //         $filters .= "[{$lastOutput}]format=rgba";   // fixed: removed [v]

    //         $media->filters()->custom($filters, null, '[v]');

    //         $output = \ProtoneMedia\LaravelFFMpeg\Filesystem\Media::make(
    //             'public',
    //             $movPath                                     // changed: output MOV instead of WebM
    //         );

    //         $media->export()
    //             ->addFormatOutputMapping($movFormat, $output, ['[v]']) // changed
    //             ->save();
    //     }

    //     FFMpeg::fromDisk('public')                            // added
    //         ->open($movPath)                                  // added
    //         ->getFrameFromSeconds($this->screenshotSecond)  // added
    //         ->export()
    //         ->toDisk('public')
    //         ->save($snapshotPath);                            // added

    //     $mediaService->updateMediaScreenshots($this->mediaId, '/storage/' . $snapshotPath);

    //     FFMpeg::fromDisk('public')                            // added
    //         ->open($movPath)                                  // added
    //         ->export()
    //         ->toDisk('public')
    //         ->inFormat($format)
    //         ->save($videoPath);                               // added

    //     Storage::disk('public')->delete($movPath);         // Remove intermediate MOV once screenshot and WebM are created
    //     $duration = round(microtime(true) - $startTime, 2);

    //     Log::info('Job Finished', [
    //         'file' => "storage/videos/$finalWebm",
    //         'duration_seconds' => $duration,
    //     ]);

    //     // ConvertedVideo::create([
    //     //     'job_id' => $this->jobId,
    //     //     'webm_file_path' => "videos/$finalWebm"
    //     // ]);
    //     $mediaService->updateVideos([
    //         [
    //             'job_id'   => $this->jobId,
    //             'media_id' => $this->mediaId,
    //             'locale'   => 'en',
    //             'webm'     => $videoPath,
    //             'mp4'      => null,
    //             'snapshot' => $snapshotPath,                  // added
    //         ]
    //     ]);
    //     // Storage::disk('public')->delete($movPath);         // optional cleanup
    // }

     //for local file path, video and snapshot both with codex   // 20260107-width=original
    // public function handle(MediaService $mediaService)
    // {
    //     Log::info('we are inside the job now');
    //     $startTime = microtime(true);

    //     // Collect non-empty videos (order preserved)
    //     $videos = array_values(array_filter([
    //         $this->video1Path,
    //         $this->video2Path,
    //         $this->video3Path,
    //         $this->video4Path,
    //     ]));

    //     if (count($videos) === 0) {
    //         Log::warning('Video not available');
    //         return;
    //     }

    //     Log::info('Job Started', [
    //         'videos' => $videos,
    //         'count'  => count($videos),
    //     ]);

    //     Storage::disk('public')->makeDirectory('videos');
    //     Storage::disk('public')->makeDirectory('snapshots');

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";
    //     $videoPath = "videos/$finalWebm";
    //     $snapshotPath = "snapshots/snap_{$timestamp}.png";

    //     $videoFullPath = Storage::disk('public')->path($videoPath);
    //     $snapshotFullPath = Storage::disk('public')->path($snapshotPath);

    //     // Resolve absolute paths for ffmpeg (keep as-is if already absolute/URL)
    //     $inputPaths = array_map(function ($video) {
    //         return Storage::disk('public')->exists($video)
    //             ? Storage::disk('public')->path($video)
    //             : $video;
    //     }, $videos);

    //     // Build filter: overlay all inputs, keep RGBA, then split to WEBM + PNG frame
    //     $filters = [];
    //     foreach ($inputPaths as $index => $unused) {
    //         $filters[] = "[{$index}:v]format=rgba[v{$index}]";
    //     }

    //     if (count($inputPaths) > 1) {
    //         $filters[] = "[v0][v1]overlay=0:0[o1]";
    //         for ($i = 2; $i < count($inputPaths); $i++) {
    //             $prev = 'o' . ($i - 1);
    //             $filters[] = "[{$prev}][v{$i}]overlay=0:0[o{$i}]";
    //         }
    //         $lastOutput = 'o' . (count($inputPaths) - 1);
    //     } else {
    //         $lastOutput = 'v0';
    //     }

    //     $screenshotSecond = max(0, (float) ($this->screenshotSecond ?? 0));
    //     $filters[] = "[{$lastOutput}]format=rgba[merged]";
    //     $filters[] = "[merged]split=2[webm][pngsrc]";

    //     $filterComplex = implode(';', $filters);

    //     $ffmpegBinary = config('ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';

    //     $command = array_merge(
    //         [$ffmpegBinary, '-y'],
    //         collect($inputPaths)->flatMap(function ($path) {
    //             return ['-i', $path];
    //         })->toArray(),
    //         [
    //             '-filter_complex',
    //             $filterComplex,
    //             // WEBM output
    //             '-map',
    //             '[webm]',
    //             '-c:v',
    //             'libvpx-vp9',
    //             '-pix_fmt',
    //             'yuva420p',
    //             '-crf',
    //             '32',
    //             '-b:v',
    //             '0',
    //             '-cpu-used',
    //             '6',
    //             '-deadline',
    //             'realtime',
    //             '-row-mt',
    //             '1',
    //             '-tile-columns',
    //             '2',
    //             '-tile-rows',
    //             '1',
    //             '-threads',
    //             '4',
    //             $videoFullPath,
    //             // PNG snapshot output (seek per-output)
    //             '-ss',
    //             $screenshotSecond,
    //             // PNG snapshot output
    //             '-map',
    //             '[pngsrc]',
    //             '-frames:v',
    //             '1',
    //             '-c:v',
    //             'png',
    //             '-pix_fmt',
    //             'rgba',
    //             $snapshotFullPath,
    //         ]
    //     );

    //     $process = new Process($command);
    //     $process->setTimeout(0);
    //     $process->run();

    //     if (!$process->isSuccessful()) {
    //         Log::error('ffmpeg merge failed', [
    //             'error' => $process->getErrorOutput(),
    //             'command' => $command,
    //         ]);
    //         throw new \RuntimeException('ffmpeg merge failed: ' . $process->getErrorOutput());
    //     }

    //     $mediaService->updateMediaScreenshots($this->mediaId, '/storage/' . $snapshotPath);

    //     $duration = round(microtime(true) - $startTime, 2);

    //     Log::info('Job Finished', [
    //         'file' => "storage/videos/$finalWebm",
    //         'duration_seconds' => $duration,
    //     ]);

    //     // ConvertedVideo::create([
    //     //     'job_id' => $this->jobId,
    //     //     'webm_file_path' => "videos/$finalWebm"
    //     // ]);
    //     $mediaService->updateVideos([
    //         [
    //             'job_id'   => $this->jobId,
    //             'media_id' => $this->mediaId,
    //             'locale'   => 'en',
    //             'webm'     => $videoPath,
    //             'mp4'      => null,
    //             'snapshot' => $snapshotPath,                  // added
    //         ]
    //     ]);
    //     // Storage::disk('public')->delete($movPath);         // optional cleanup
    // }

    //for local file path, video and snapshot both with codex   // 20260107-width=original
    public function handle(MediaService $mediaService)
    {
        Log::info('we are inside the job now');
        $startTime = microtime(true);

        // Collect non-empty videos (order preserved)
        $videos = array_values(array_filter([
            $this->video1Path,
            $this->video2Path,
            $this->video3Path,
            $this->video4Path,
        ]));

        if (count($videos) === 0) {
            Log::warning('Video not available');
            return;
        }

        Log::info('Job Started', [
            'videos' => $videos,
            'count'  => count($videos),
        ]);

        Storage::disk('public')->makeDirectory('videos');
        Storage::disk('public')->makeDirectory('snapshots');

        $timestamp = time();
        $finalWebm = "merged_{$timestamp}.webm";
        $videoPath = "videos/$finalWebm";
        $snapshotPath = "snapshots/snap_{$timestamp}.png";

        $videoFullPath = Storage::disk('public')->path($videoPath);
        $snapshotFullPath = Storage::disk('public')->path($snapshotPath);

        // Resolve absolute paths for ffmpeg (keep as-is if already absolute/URL)
        $inputPaths = array_map(function ($video) {
            return Storage::disk('public')->exists($video)
                ? Storage::disk('public')->path($video)
                : $video;
        }, $videos);

        // $targetFps = 15;
        // $maxWidth = 720;

        // Build filter: overlay all inputs, keep RGBA, then split to WEBM + PNG frame
        $filters = [];
        foreach ($inputPaths as $index => $unused) {
            // $filters[] = "[{$index}:v]format=rgba,scale=w='min(iw\\,{$maxWidth})':h=-2:flags=fast_bilinear[v{$index}]";
            $filters[] = "[{$index}:v]format=rgba[v{$index}]";
        }

        if (count($inputPaths) > 1) {
            $filters[] = "[v0][v1]overlay=0:0[o1]";
            for ($i = 2; $i < count($inputPaths); $i++) {
                $prev = 'o' . ($i - 1);
                $filters[] = "[{$prev}][v{$i}]overlay=0:0[o{$i}]";
            }
            $lastOutput = 'o' . (count($inputPaths) - 1);
        } else {
            $lastOutput = 'v0';
        }

        $screenshotSecond = max(0, (float) ($this->screenshotSecond ?? 0));
        $filters[] = "[{$lastOutput}]format=rgba[merged]";
        $filters[] = "[merged]split=2[webm][pngsrc]";

        $filterComplex = implode(';', $filters);

        $ffmpegBinary = config('ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';

        $command = array_merge(
            [$ffmpegBinary, '-y'],
            collect($inputPaths)->flatMap(function ($path) {
                return ['-i', $path];
            })->toArray(),
            [
                '-filter_complex',
                $filterComplex,
                // WEBM output
                '-map',
                '[webm]',
                '-c:v',
                'libvpx-vp9',
                '-pix_fmt',
                'yuva420p',
                '-crf',
                '36',
                '-b:v',
                '0',
                '-cpu-used',
                '6',
                '-deadline',
                'realtime',
                '-row-mt',
                '1',
                '-tile-columns',
                '2',
                '-tile-rows',
                '1',
                '-threads',
                '4',
                $videoFullPath,
                // PNG snapshot output (seek per-output)
                '-ss',
                $screenshotSecond,
                // PNG snapshot output
                '-map',
                '[pngsrc]',
                '-frames:v',
                '1',
                '-c:v',
                'png',
                '-pix_fmt',
                'rgba',
                $snapshotFullPath,
            ]
        );

        $process = new Process($command);
        $process->setTimeout(0);
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('ffmpeg merge failed', [
                'error' => $process->getErrorOutput(),
                'command' => $command,
            ]);
            throw new \RuntimeException('ffmpeg merge failed: ' . $process->getErrorOutput());
        }

        $mediaService->updateMediaScreenshots($this->mediaId, '/storage/' . $snapshotPath);

        $duration = round(microtime(true) - $startTime, 2);

        Log::info('Job Finished', [
            'file' => "storage/videos/$finalWebm",
            'duration_seconds' => $duration,
        ]);

        // ConvertedVideo::create([
        //     'job_id' => $this->jobId,
        //     'webm_file_path' => "videos/$finalWebm"
        // ]);
        $mediaService->updateVideos([
            [
                'job_id'   => $this->jobId,
                'media_id' => $this->mediaId,
                'locale'   => 'en',
                'webm'     => $videoPath,
                'mp4'      => null,
                'snapshot' => $snapshotPath,                  // added
            ]
        ]);
        // Storage::disk('public')->delete($movPath);         // optional cleanup
    }


    //merging then converting in webM separately with package sdk
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();
    //     $mergedMov = "merged_{$timestamp}.mov";
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     // STEP 1: MERGE MOV TRANSPARENT (qtrle/QuickTime Animation)
    //     $movFormat = new \FFMpeg\Format\Video\Ogg();
    //     $movFormat->setAdditionalParameters([
    //         '-c:v',
    //         'qtrle',       // Transparent MOV codec
    //         '-pix_fmt',
    //         'argb',    // Full alpha channel
    //         '-an'                  // No audio
    //     ]);

    //     $movOutput = Media::make('public', "videos/$mergedMov");

    //     $media = FFMpeg::openUrl([
    //         $this->video1Path,
    //         $this->video2Path,
    //     ]);

    //     $media->filters()->custom(
    //         '[0:v][1:v]overlay=0:0:format=auto,format=argb',
    //         null,
    //         '[v]'
    //     );

    //     $media->export()
    //         ->addFormatOutputMapping($movFormat, $movOutput, ['[v]'])
    //         ->save();

    //     Log::info("Merged MOV created", [
    //         'file' => "storage/videos/$mergedMov"
    //     ]);

    //     // STEP 2: CONVERT MOV → WEBM (VP9 + alpha)
    //     $webmFormat = new WebM();
    //     $webmFormat->setAdditionalParameters([
    //         '-c:v',
    //         'libvpx-vp9',
    //         '-pix_fmt',
    //         'yuva420p',
    //         '-crf',
    //         '32',
    //         '-b:v',
    //         '0',
    //         '-an'
    //     ]);

    //     $response = FFMpeg::fromDisk('public')
    //         ->open("videos/$mergedMov")
    //         ->export()
    //         ->inFormat($webmFormat)
    //         ->save("videos/$finalWebm");

    //     Log::info("WebM created", [
    //         'file' => "storage/videos/$finalWebm"
    //     ]);
    // }

    //optimize converting in webM
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();
    //     $finalWebm = "merged_{$timestamp}.webm";

    //     try {
    //         // Open two input videos (URLs)
    //         $media = FFMpeg::openUrl([
    //             $this->video1Path,
    //             $this->video2Path,
    //         ]);

    //         /**
    //          * Complex filter:
    //          * - overlay video2 on video1
    //          * - preserve alpha
    //          */
    //         $media->filters()->custom(
    //             '[0:v][1:v]overlay=0:0:format=auto,format=yuva420p',
    //             null,
    //             '[v]'
    //         );

    //         // WebM (VP9 + alpha)
    //         $webmFormat = new \FFMpeg\Format\Video\WebM();
    //         $webmFormat->setAdditionalParameters([
    //             '-c:v',
    //             'libvpx-vp9',
    //             '-pix_fmt',
    //             'yuva420p',
    //             '-crf',
    //             '32',
    //             '-b:v',
    //             '0',
    //             '-an',
    //             '-threads',
    //             '8'
    //         ]);

    //         // Export directly to WebM (NO intermediate MOV)
    //         $media->export()
    //             ->addFormatOutputMapping($webmFormat, Media::make('public', "videos/$finalWebm"), ['[v]'])
    //             ->save();

    //         Log::info("WebM created", [
    //             'file' => "storage/videos/$finalWebm"
    //         ]);
    //     } catch (\Throwable $e) {
    //         Log::error("Video merge failed", [
    //             'error' => $e->getMessage()
    //         ]);
    //     } finally {
    //         // Cleanup source files
    //         @unlink($this->video1Path);
    //         @unlink($this->video2Path);
    //     }
    // }

    // convert in APNG
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();
    //     $mergedMov = "merged_{$timestamp}.mov";
    //     $finalApng = "merged_{$timestamp}.apng";

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 1: MERGE / OVERLAY MOV (TRANSPARENT)
    //     |--------------------------------------------------------------------------
    //     */

    //     $movFormat = new \FFMpeg\Format\Video\Ogg();
    //     $movFormat->setAdditionalParameters([
    //         '-c:v',
    //         'qtrle',
    //         '-pix_fmt',
    //         'argb',
    //         '-an'
    //     ]);

    //     $movOutput = Media::make('public', "videos/{$mergedMov}");

    //     $media = FFMpeg::openUrl([
    //         $this->video1Path,
    //         $this->video2Path,
    //     ]);

    //     $media->filters()->custom(
    //         '[0:v][1:v]overlay=0:0:format=auto,format=argb',
    //         null,
    //         '[v]'
    //     );

    //     $media->export()
    //         ->addFormatOutputMapping($movFormat, $movOutput, ['[v]'])
    //         ->save();

    //     Log::info("Merged MOV created", [
    //         'file' => "storage/videos/{$mergedMov}"
    //     ]);

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 2: CONVERT MOV → APNG (RAW FFMPEG – REQUIRED)
    //     |--------------------------------------------------------------------------
    //     | pbmedia DOES NOT support APNG properly, so we must use raw ffmpeg
    //     */

    //     $inputMov = storage_path("app/public/videos/{$mergedMov}");
    //     $outputApng = storage_path("app/public/videos/{$finalApng}");

    //     $ffmpegBinary = config('ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';

    //     // $command = [
    //     //     $ffmpegBinary,
    //     //     '-y',
    //     //     '-i',
    //     //     $inputMov,
    //     //     '-vf',
    //     //     'fps=25,scale=720:-2:flags=lanczos,format=rgba',
    //     //     '-c:v',
    //     //     'apng',
    //     //     '-plays',
    //     //     '0',
    //     //     $outputApng,
    //     // ];
    //     $command = [
    //         $ffmpegBinary,
    //         '-y',
    //         '-i',
    //         $inputMov,
    //         '-vf',
    //         'format=rgba',
    //         '-c:v',
    //         'apng',
    //         '-plays',
    //         '0',
    //         $outputApng,
    //     ];

    //     $process = new Process($command);
    //     $process->setTimeout(0); // VERY IMPORTANT
    //     $process->run();

    //     if (!$process->isSuccessful()) {
    //         Log::error('APNG conversion failed', [
    //             'error' => $process->getErrorOutput(),
    //         ]);
    //         throw new \Exception('APNG conversion failed');
    //     }

    //     Log::info("APNG created (TEST ONLY)", [
    //         'file' => "storage/videos/{$finalApng}"
    //     ]);
    // }

    //convert to apng with optimization while keeping the code almost same
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();
    //     $mergedMov = "merged_{$timestamp}.mov";
    //     $finalApng = "merged_{$timestamp}.apng";
    //     $palettePng = "palette_{$timestamp}.png";

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 1: MERGE / OVERLAY MOV (LOSSLESS, KEEP ALPHA)
    //     |--------------------------------------------------------------------------
    //     */

    //     $movFormat = new \FFMpeg\Format\Video\Ogg();
    //     $movFormat->setAdditionalParameters([
    //         '-c:v',
    //         'qtrle',
    //         '-pix_fmt',
    //         'argb',
    //         '-an'
    //     ]);

    //     $movOutput = Media::make('public', "videos/{$mergedMov}");

    //     $media = FFMpeg::openUrl([
    //         $this->video1Path,
    //         $this->video2Path,
    //     ]);

    //     $media->filters()->custom(
    //         '[0:v][1:v]overlay=0:0:format=auto,format=argb',
    //         null,
    //         '[v]'
    //     );

    //     $media->export()
    //         ->addFormatOutputMapping($movFormat, $movOutput, ['[v]'])
    //         ->save();

    //     Log::info("Merged MOV created", [
    //         'file' => "storage/videos/{$mergedMov}"
    //     ]);

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 2A: GENERATE PALETTE (LOWER QUALITY, KEEP TRANSPARENCY)
    //     |--------------------------------------------------------------------------
    //     */

    //     $inputMov = storage_path("app/public/videos/{$mergedMov}");
    //     $outputApng = storage_path("app/public/videos/{$finalApng}");
    //     $palettePath = storage_path("app/public/videos/{$palettePng}");

    //     $ffmpegBinary = config('ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';

    //     $paletteCommand = [
    //         $ffmpegBinary,
    //         '-y',
    //         '-i',
    //         $inputMov,
    //         '-vf',
    //         'fps=30,scale=720:-2:flags=lanczos,palettegen=max_colors=128:reserve_transparent=on',
    //         $palettePath,
    //     ];

    //     $paletteProcess = new Process($paletteCommand);
    //     $paletteProcess->setTimeout(0);
    //     $paletteProcess->run();

    //     if (!$paletteProcess->isSuccessful()) {
    //         Log::error('Palette generation failed', [
    //             'error' => $paletteProcess->getErrorOutput(),
    //         ]);
    //         throw new \Exception('Palette generation failed');
    //     }

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 2B: CONVERT MOV → APNG USING PALETTE (OPTIMIZED)
    //     |--------------------------------------------------------------------------
    //     */

    //     $apngCommand = [
    //         $ffmpegBinary,
    //         '-y',
    //         '-i',
    //         $inputMov,
    //         '-i',
    //         $palettePath,
    //         '-lavfi',
    //         'fps=30,scale=720:-2:flags=lanczos,paletteuse=dither=bayer:bayer_scale=5',
    //         // 'fps=20,scale=720:-2:flags=lanczos,paletteuse=dither=none',
    //         '-c:v',
    //         'apng',
    //         '-plays',
    //         '0',
    //         $outputApng,
    //     ];

    //     $apngProcess = new Process($apngCommand);
    //     $apngProcess->setTimeout(0);
    //     $apngProcess->run();

    //     if (!$apngProcess->isSuccessful()) {
    //         Log::error('APNG conversion failed', [
    //             'error' => $apngProcess->getErrorOutput(),
    //         ]);
    //         throw new \Exception('APNG conversion failed');
    //     }

    //     Log::info("Optimized APNG created", [
    //         'file' => "storage/videos/{$finalApng}"
    //     ]);
    // }

    // convert in APNG with optimization
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();
    //     $mergedMov = "merged_{$timestamp}.mov";
    //     $finalApng = "merged_{$timestamp}.apng";
    //     $optimizedApng = "merged_{$timestamp}_opt.apng";

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 1: MERGE / OVERLAY MOV (TRANSPARENT)
    //     |--------------------------------------------------------------------------
    //     */

    //     $movFormat = new \FFMpeg\Format\Video\Ogg();
    //     // $movFormat->setAdditionalParameters([
    //     //     '-c:v',
    //     //     'qtrle',        // Lossless, alpha supported
    //     //     '-pix_fmt',
    //     //     'argb',
    //     //     '-an'
    //     // ]);
    //     $movFormat->setAdditionalParameters([
    //         '-c:v',
    //         'prores_ks',
    //         '-profile:v',
    //         '4444',
    //         '-pix_fmt',
    //         'yuva444p10le',
    //         '-r',
    //         '12',            // IMPORTANT: lower FPS at merge
    //         '-an'
    //     ]);

    //     $movOutput = Media::make('public', "videos/{$mergedMov}");

    //     $media = FFMpeg::openUrl([
    //         $this->video1Path,
    //         $this->video2Path,
    //     ]);

    //     // Overlay preserving transparency
    //     $media->filters()->custom(
    //         '[0:v][1:v]overlay=0:0:format=auto,format=argb',
    //         null,
    //         '[v]'
    //     );

    //     $media->export()
    //         ->addFormatOutputMapping($movFormat, $movOutput, ['[v]'])
    //         ->save();

    //     Log::info("Merged MOV created", [
    //         'file' => "storage/videos/{$mergedMov}"
    //     ]);

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 2: CONVERT MOV → APNG (RAW FFMPEG)
    //     |--------------------------------------------------------------------------
    //     */

    //     $inputMov = storage_path("app/public/videos/{$mergedMov}");
    //     $outputApng = storage_path("app/public/videos/{$finalApng}");

    //     $ffmpegBinary = config('ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';

    //     // Optimized: lower FPS + smaller resolution
    //     $command = [
    //         $ffmpegBinary,
    //         '-y',
    //         '-i',
    //         $inputMov,
    //         '-vf',
    //         'fps=25,scale=480:-2:flags=lanczos,format=rgba', // FPS + resize
    //         '-c:v',
    //         'apng',
    //         '-plays',
    //         '0',
    //         $outputApng,
    //     ];

    //     $process = new Process($command);
    //     $process->setTimeout(0);
    //     $process->run();

    //     if (!$process->isSuccessful()) {
    //         Log::error('APNG conversion failed', [
    //             'error' => $process->getErrorOutput(),
    //         ]);
    //         throw new \Exception('APNG conversion failed');
    //     }

    //     Log::info("APNG created", [
    //         'file' => "storage/videos/{$finalApng}"
    //     ]);

    //     /*
    //     |--------------------------------------------------------------------------
    //     | STEP 3: OPTIONAL - Optimize APNG (apngquant)
    //     |--------------------------------------------------------------------------
    //     | Requires apngquant installed on server: https://pngquant.org/apng.html
    //     */

    //     $apngQuantBinary = '/usr/bin/apngquant'; // change if different
    //     if (file_exists($apngQuantBinary)) {
    //         $optimizedOutput = storage_path("app/public/videos/{$optimizedApng}");
    //         $optCommand = [
    //             $apngQuantBinary,
    //             '--speed',
    //             '1',
    //             '--quality',
    //             '70-90',
    //             $outputApng,
    //             '-o',
    //             $optimizedOutput,
    //         ];

    //         $optProcess = new Process($optCommand);
    //         $optProcess->setTimeout(0);
    //         $optProcess->run();

    //         if ($optProcess->isSuccessful()) {
    //             Log::info("APNG optimized", [
    //                 'file' => "storage/videos/{$optimizedApng}"
    //             ]);
    //         } else {
    //             Log::warning("APNG optimization failed", [
    //                 'error' => $optProcess->getErrorOutput(),
    //             ]);
    //         }
    //     }
    // }

    // // convert in webp
    // public function handle()
    // {
    //     Log::info("Job Started", [
    //         'video1' => $this->video1Path,
    //         'video2' => $this->video2Path,
    //     ]);

    //     $timestamp = time();

    //     $mergedMov  = "merged_{$timestamp}.mov";
    //     $finalWebp  = "merged_{$timestamp}.webp";

    //     // -----------------------------------
    //     // STEP 1: MERGE MOV WITH TRANSPARENCY
    //     // -----------------------------------

    //     $movFormat = new \FFMpeg\Format\Video\Ogg();
    //     $movFormat->setAdditionalParameters([
    //         '-c:v',
    //         'qtrle',     // QuickTime Animation (alpha)
    //         '-pix_fmt',
    //         'argb',  // Full alpha channel
    //         '-an'                // No audio
    //     ]);

    //     $movOutput = Media::make('public', "videos/{$mergedMov}");

    //     $media = FFMpeg::openUrl([
    //         $this->video1Path,
    //         $this->video2Path,
    //     ]);

    //     // Overlay preserving transparency
    //     $media->filters()->custom(
    //         '[0:v][1:v]overlay=0:0:format=auto,format=argb',
    //         null,
    //         '[v]'
    //     );

    //     $media->export()
    //         ->addFormatOutputMapping($movFormat, $movOutput, ['[v]'])
    //         ->save();

    //     Log::info("Merged MOV created", [
    //         'file' => "storage/videos/{$mergedMov}"
    //     ]);

    //     // -----------------------------------
    //     // STEP 2: CONVERT MOV → ANIMATED WEBP
    //     // -----------------------------------

    //     $webpFormat = new \FFMpeg\Format\Video\Ogg(); // FFmpeg workaround container
    //     $webpFormat->setAdditionalParameters([
    //         '-vcodec',
    //         'libwebp',
    //         '-pix_fmt',
    //         'yuva420p', // Alpha support
    //         '-loop',
    //         '0',           // Infinite loop
    //         '-lossless',
    //         '0',       // 1 = lossless (very large)
    //         '-qscale',
    //         '75',        // Quality (lower = better)
    //         '-preset',
    //         'picture',
    //         '-an'                   // No audio
    //     ]);

    //     // $webpFormat->setAdditionalParameters([
    //     //     '-vcodec',
    //     //     'libwebp',

    //     //     // MOST IMPORTANT FIXES
    //     //     '-vf',
    //     //     'fps=8',           // LOWER FPS = fewer ghost frames
    //     //     '-lossless',
    //     //     '1',         // FULL frames, no inter-frame blending

    //     //     // Transparency
    //     //     '-pix_fmt',
    //     //     'yuva420p',

    //     //     // Animation behavior
    //     //     '-loop',
    //     //     '0',

    //     //     // WebP tuning
    //     //     '-preset',
    //     //     'picture',

    //     //     // No audio
    //     //     '-an'
    //     // ]);

    //     FFMpeg::fromDisk('public')
    //         ->open("videos/{$mergedMov}")
    //         ->export()
    //         ->inFormat($webpFormat)
    //         ->save("videos/{$finalWebp}");

    //     Log::info("WebP created", [
    //         'file' => "storage/videos/{$finalWebp}"
    //     ]);
    // }
}
