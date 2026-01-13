<?php

namespace App\Services;

use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\ModelMeta;
use App\Models\MediaToken;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ProtoneMedia\LaravelFFMpeg\Exporters\MediaExporter;
use ProtoneMedia\LaravelFFMpeg\FFMpeg\ImageFormat;
use ProtoneMedia\LaravelFFMpeg\Filesystem\Media as FFMpegMedia;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class MediaService
{
    public function store(array $data)
    {
        $media = Media::create($data['media']);

        // foreach ($data['assets'] ?? [] as $asset) {
        //     MediaAsset::create([
        //         'media_id'   => $media->id,
        //         'locale'     => $asset['locale'],
        //         'asset_webm' => $asset['webm'] ?? null,
        //         'asset_mp4'  => $asset['mp4'] ?? null,
        //     ]);
        // }

        foreach ($data['players'] ?? [] as $key => $player) {
            ModelMeta::updateOrCreate(
                [
                    'model_id' => $media->id,
                    'model_type' => Media::class,
                    'key' => 'players',
                    'value' => $player['id'],
                ],
                ['position' => $key]
            );
        }
        $this->storeMediaTokens($media->id, $data['players'] ?? []);

        return $media;
    }
    
    public function updateVideos(array $data)
    {
        foreach ($data as $asset) {
            MediaAsset::create([
                'job_id'     => $asset['job_id'],
                'media_id'   => $asset['media_id'],
                'locale'     => $asset['locale'],
                'asset_webm' => $asset['webm'],
                'asset_mp4'  => $asset['mp4'],
            ]);
        }
    }

    public function updateMediaScreenshots(int $mediaId, string $screenshotPath)
    {
        $media = Media::find($mediaId);
        if ($media) {
            $media->overlay_image = $screenshotPath;
            $media->save();
        }
    }

    public function mergeOverlayImages(array $imagePaths): ?string
    {
        $imagePaths = array_values(array_filter($imagePaths));
        if (count($imagePaths) === 0) {
            return null;
        }

        $disk = Storage::disk('public');
        $disk->makeDirectory('snapshots');

        $timestamp = time();
        $outputPath = "snapshots/overlay_{$timestamp}.png";
        $outputFullPath = $disk->path($outputPath);

        $normalizedPaths = [];
        foreach ($imagePaths as $path) {
            if (Str::startsWith($path, ['http://', 'https://'])) {
                $normalizedPaths[] = $path;
                continue;
            }

            $normalized = ltrim($path, '/');
            if (Str::startsWith($normalized, 'storage/')) {
                $normalized = substr($normalized, strlen('storage/'));
            }

            $publicRoot = rtrim($disk->path(''), '\\/');
            if (Str::startsWith($path, $publicRoot)) {
                $normalized = ltrim(substr($path, strlen($publicRoot)), '\\/');
            }

            $normalizedPaths[] = $normalized;
        }

        $filters = [];
        if (count($normalizedPaths) === 1) {
            $filters[] = '[0:v]format=rgba[out]';
        } else {
            $filters[] = '[0:v]format=rgba[base]';
            $prev = 'base';
            for ($i = 1; $i < count($normalizedPaths); $i++) {
                $label = "tmp{$i}";
                $filters[] = "[{$prev}][{$i}:v]overlay=0:0:format=auto[{$label}]";
                $prev = $label;
            }
            $filters[] = "[{$prev}]format=rgba[out]";
        }

        $filterComplex = implode(';', $filters);

        try {
            $opener = FFMpeg::fromDisk('public');
            foreach ($normalizedPaths as $path) {
                if (Str::startsWith($path, ['http://', 'https://'])) {
                    $opener->openUrl($path);
                } else {
                    $opener->open($path);
                }
            }

            $driver = $opener->getAdvancedDriver();
            $driver->addFilter('', $filterComplex, '[out]');

            $outputMedia = FFMpegMedia::make('public', $outputPath);
            $format = new ImageFormat();

            (new MediaExporter($driver))
                ->addFormatOutputMapping($format, $outputMedia, ['[out]'], true, false)
                ->save();
        } catch (\Throwable $e) {
            Log::error('ffmpeg image merge failed', [
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('ffmpeg image merge failed: ' . $e->getMessage(), 0, $e);
        }

        return $outputPath;
    }

    public function takeTransparentScreenshot(string $inputPath, int $second): string
    {
        $timestamp = time();
        $outputPath = storage_path("app/public/media/overlay_image/{$timestamp}.png");

        $cmd = sprintf(
            'ffmpeg -y -i "%s" -ss %d -frames:v 1 -c:v png "%s"',
            $inputPath,
            $second,
            $outputPath
        );

        exec($cmd, $output, $status);

        if ($status !== 0) {
            throw new \Exception('FFmpeg screenshot failed');
        }

        return "media/overlay_image/{$timestamp}.png";
    }

    private function storeMediaTokens(int $mediaId, array $players): void
    {
        if (empty($players)) {
            return;
        }

        $rows = [];
        foreach ($players as $player) {
            if (empty($player['name']) || !isset($player['position'])) {
                continue;
            }

            $rows[] = [
                'media_id' => $mediaId,
                'token' => $player['name'] . '_' . $player['position'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!empty($rows)) {
            MediaToken::insert($rows);
        }
    }
}
