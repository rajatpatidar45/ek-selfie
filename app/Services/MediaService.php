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
}
