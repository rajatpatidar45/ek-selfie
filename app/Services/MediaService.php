<?php

namespace App\Services;

use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\ModelMeta;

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

}
