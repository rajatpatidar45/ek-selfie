<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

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

    public function handle()
    {
        // FFmpeg absolute path
        // $FFMPEG = "C:\\Users\\Admin\\AppData\\Local\\Microsoft\\WinGet\\Packages\\Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe\\ffmpeg-8.0-full_build\\bin\\ffmpeg.exe";
        $FFMPEG = "/usr/bin/ffmpeg";

        Log::info("Job Started. Files:", [
            'video1' => $this->video1Path,
            'video2' => $this->video2Path,
            'ffmpeg_path' => $FFMPEG
        ]);

        // $storagePath = storage_path('app');
        // $outputDir = $storagePath . '/videos';
        // $outputDir = public_path('videos');

        // if (!file_exists($outputDir)) {
        //     mkdir($outputDir, 0775, true);
        // }

        $outputDir = storage_path('app/public/videos');
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0775, true);
        }

        $timestamp = time();
        $finalWebm = $outputDir . "/merged_{$timestamp}.webm";

        /**
         * OVERLAY TRANSPARENT VIDEO ON TOP OF ANOTHER
         * ---------------------------------------------------------
         * [0:v] = video1  (background)
         * [1:v] = video2  (overlay with alpha)
         */

        // $overlayCmd =
        //     "\"$FFMPEG\" -y -i \"{$this->video1Path}\" -i \"{$this->video2Path}\" " .
        //     "-filter_complex \"[1:v]format=rgba[ov];[0:v][ov]overlay=0:0:format=auto\" " .
        //     "-c:v libvpx-vp9 -pix_fmt yuva420p \"$finalWebm\"";

        $overlayCmd = "\"$FFMPEG\" -y -i \"$this->video1Path\" -i \"$this->video2Path\" "
            . "-filter_complex \"[0:v][1:v]overlay=0:0:format=auto\" "
            . "-c:v vp9 -pix_fmt yuva420p \"$finalWebm\"";

        Log::info("Running overlay merge command", ['cmd' => $overlayCmd]);

        exec($overlayCmd . " 2>&1", $overlayOutput, $overlayReturn);

        Log::info("Overlay merge output", [
            'output' => $overlayOutput,
            'return' => $overlayReturn
        ]);

        if ($overlayReturn !== 0) {
            Log::error("Overlay merge failed", ["return" => $overlayReturn]);
            return;
        }

        // Cleanup temp videos
        @unlink($this->video1Path);
        @unlink($this->video2Path);

        Log::info("Cleanup done. Job Finished.", [
            "final_file" => $finalWebm
        ]);
    }
}
