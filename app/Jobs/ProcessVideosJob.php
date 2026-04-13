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
use Illuminate\Support\Str;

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

        $outputId = (string) Str::uuid();
        $finalWebm = "merged_{$outputId}.webm";
        $videoPath = "videos/$finalWebm";
        $videoFullPath = Storage::disk('public')->path($videoPath);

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

        $filters[] = "[{$lastOutput}]format=yuva420p[webm]";

        $filterComplex = implode(';', $filters);

        // $ffmpegBinary = config('ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';
        $ffmpegBinary = config('laravel-ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';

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
            ]
        ]);
        // Storage::disk('public')->delete($movPath);         // optional cleanup
    }
}


