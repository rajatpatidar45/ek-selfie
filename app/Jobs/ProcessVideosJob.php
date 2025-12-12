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

class ProcessVideosJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $video1Path;
    public $video2Path;

    // Unlimited timeout for long ffmpeg
    public $timeout = 0;

    public function __construct($video1Path, $video2Path)
    {
        $this->video1Path = $video1Path;
        $this->video2Path = $video2Path;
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

    // //merging and converting together with package sdk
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

    //     // Assuming your videos are in storage/app/processing
    //     $video1 = 'processing/' . basename($this->video1Path);
    //     $video2 = 'processing/' . basename($this->video2Path);

    //     $media = FFMpeg::fromDisk('local')
    //         ->open([$video1, $video2]);

    //     // Open videos (multiple inputs)
    //     // $media = FFMpeg::fromDisk('local')
    //     //     ->open([$this->video1Path, $this->video2Path]);

    //     // Apply overlay filter
    //     $media->filters()->custom('[0:v][1:v]overlay=0:0:format=auto,format=yuva420p', null, '[v]');

    //     // Prepare output Media object
    //     $output = \ProtoneMedia\LaravelFFMpeg\Filesystem\Media::make('public', "videos/$finalWebm");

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

    //     @unlink($this->video1Path);
    //     @unlink($this->video2Path);
    // }

    //merging then converting separately with package sdk
    public function handle()
    {
        Log::info("Job Started", [
            'video1' => $this->video1Path,
            'video2' => $this->video2Path,
        ]);

        $timestamp = time();
        $mergedMov = "merged_{$timestamp}.mov";
        $finalWebm = "merged_{$timestamp}.webm";

        // -------------------------
        // STEP 1: MERGE MOV TRANSPARENT (qtrle/QuickTime Animation)
        // -------------------------

        // Use OGG format base (lightweight), override with qtrle(QuickTime Animation)
        $movFormat = new \FFMpeg\Format\Video\Ogg();
        $movFormat->setAdditionalParameters([
            '-c:v',
            'qtrle',       // Transparent MOV codec
            '-pix_fmt',
            'argb',    // Full alpha channel
            '-an'                  // No audio
        ]);

        $movOutput = Media::make('public', "videos/$mergedMov");

        $media = FFMpeg::fromDisk('local')
            ->open([
                'processing/' . basename($this->video1Path),
                'processing/' . basename($this->video2Path)
            ]);

        // Overlay with transparency preserved
        $media->filters()->custom(
            '[0:v][1:v]overlay=0:0:format=auto,format=argb',
            null,
            '[v]'
        );

        // Export transparent MOV
        $media->export()
            ->addFormatOutputMapping($movFormat, $movOutput, ['[v]'])
            ->save();

        Log::info("Merged MOV created", [
            'file' => "storage/videos/$mergedMov"
        ]);

        // -------------------------
        // STEP 2: CONVERT MOV → WEBM (VP9 + alpha)
        // -------------------------

        $webmFormat = new WebM();
        $webmFormat->setAdditionalParameters([
            '-c:v',
            'libvpx-vp9',
            '-pix_fmt',
            'yuva420p',  // Transparency for WebM
            '-crf',
            '32',
            '-b:v',
            '0',
            '-an'
        ]);

        $response = FFMpeg::fromDisk('public')
            ->open("videos/$mergedMov")
            ->export()
            ->inFormat($webmFormat)
            ->save("videos/$finalWebm");

        Log::info('this is the final response is the: ' . $response);

        Log::info("WebM created", [
            'file' => "storage/videos/$finalWebm"
        ]);

        // Cleanup
        @unlink($this->video1Path);
        @unlink($this->video2Path);
    }
}
