<?php

namespace App\Services;

use App\Jobs\ProcessVideosJob;
use App\Models\Artist;
use App\Models\Media;
use App\Models\MediaAsset;
use App\Models\ModelMeta;
use App\Models\MediaToken;
use App\Models\Video;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ProtoneMedia\LaravelFFMpeg\Exporters\MediaExporter;
use ProtoneMedia\LaravelFFMpeg\FFMpeg\ImageFormat;
use ProtoneMedia\LaravelFFMpeg\Filesystem\Media as FFMpegMedia;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class MediaService
{
    public function createOrGetMediaFromPlayers(array $playerInputs, array $options = []): array
    {
        Log::info('MediaService createOrGetMediaFromPlayers called', [
            'players' => $playerInputs,
            'options' => $options,
        ]);
        $cameraType = $options['camera_type'] ?? 'portrait';
        $handType = $options['hand_type'] ?? null;

        $positionOverride = null;
        if ($cameraType === 'selfie' && $handType) {
            $positionOverride = $handType === 'left' ? 6 : ($handType === 'right' ? 5 : null);
        }

        $second = $cameraType == 'portrait' ? 11 : 11;
        $screenshotSecond = $options['capture_second'] ?? $second;
        $screenshotSecond = $screenshotSecond == 0 ? $second : $screenshotSecond;

        $players = [];
        $videoUrls = [];
        $imageUrls = [];
        $nameParts = [];

        foreach ($playerInputs as $input) {
            $playerId = $input['player_id'] ?? $input['id'] ?? null;
            $position = $input['position'] ?? null;
            if ($position === null) {
                continue;
            }

            $position = $positionOverride ?? $position;
            $playerSlug = $input['name'] ?? $input['slug'] ?? null;

            if (!$playerSlug) {
                if (!$playerId) {
                    return [
                        'status_code' => 422,
                        'payload' => [
                            'status' => false,
                            'message' => 'Player id is required.',
                        ],
                    ];
                }

                $playerName = Artist::where('id', $playerId)->value('name');
                if (!$playerName) {
                    Log::error('Artist not found', ['player_id' => $playerId]);
                    return [
                        'status_code' => 404,
                        'payload' => [
                            'status' => false,
                            'message' => "Artist not found for player id {$playerId}",
                        ],
                    ];
                }

                $playerSlug = Str::slug($playerName, '_');
            }

            $video = Video::where('name', $playerSlug)
                ->where('position', $position)
                ->first(['url', 'image_url', 'artist_id']);

            if (!$video || !$video->url) {
                Log::error('Video not found', ['player' => $playerSlug, 'position' => $position]);
                return [
                    'status_code' => 404,
                    'payload' => [
                        'status' => false,
                        'message' => "Video not found for {$playerSlug} position {$position}",
                    ],
                ];
            }

            if (empty($video->image_url)) {
                Log::error('Image not found', ['player' => $playerSlug, 'position' => $position]);
                return [
                    'status_code' => 404,
                    'payload' => [
                        'status' => false,
                        'message' => "Image not found for {$playerSlug} position {$position}",
                    ],
                ];
            }

            $resolvedPlayerId = $playerId ?? $video->artist_id;
            if (!$resolvedPlayerId) {
                return [
                    'status_code' => 404,
                    'payload' => [
                        'status' => false,
                        'message' => "Artist not found for {$playerSlug} position {$position}",
                    ],
                ];
            }

            $videoUrls[] = $video->url;
            $imageUrls[] = $video->image_url;
            $nameParts[] = "{$playerSlug}_{$position}";

            $players[] = [
                'id' => $resolvedPlayerId,
                'name' => $playerSlug,
                'position' => $position,
            ];
        }

        if (empty($players)) {
            return [
                'status_code' => 422,
                'payload' => [
                    'status' => false,
                    'message' => 'No valid players provided',
                ],
            ];
        }

        $joinedName = implode('_', $nameParts);
        $mediaId = Media::where('name', $joinedName)->value('id');
        if ($mediaId) {
            $image = Media::where('id', $mediaId)->value('overlay_image');
            if (empty($image)) {
                $overlayPath = $this->mergeOverlayImages($imageUrls);
                if ($overlayPath) {
                    $this->updateMediaScreenshots($mediaId, '/storage/' . $overlayPath);
                    $image = '/storage/' . $overlayPath;
                }
            }
            $captureSecond = Media::where('id', $mediaId)->value('capture_second');
            $webmMedia = MediaAsset::where('media_id', $mediaId)->whereNotNull('asset_webm')->whereNotNull('asset_mp4')->first();
            $webmMediaWithoutMp4 = MediaAsset::where('media_id', $mediaId)->whereNotNull('asset_webm')->whereNull('asset_mp4')->first();
            if ($webmMedia) {
                Log::info('Media already processed', [
                    'media_id' => $mediaId,
                ]);
                $webmMediaArray = $webmMedia->toArray();
                $webmMediaArray['overlay_image'] = $image;
                $webmMediaArray['capture_second'] = $captureSecond;
                return [
                    'status_code' => 200,
                    'payload' => [
                        'status' => true,
                        'message' => 'Video already processed',
                        'media_id' => $mediaId,
                        'video' => $webmMediaArray,
                    ],
                ];
            }
            if ($webmMediaWithoutMp4) {
                Log::info('Media processing running (webm ready, mp4 pending)', [
                    'media_id' => $mediaId,
                ]);
                return [
                    'status_code' => 200,
                    'payload' => [
                        'status' => 'processing_running',
                        'message' => 'Video processing already in progress',
                        'message_2' => 'asset_webm is ready but asset_mp4 is not ready',
                        'media_id' => $mediaId,
                    ],
                ];
            }
            Log::info('Media processing running', [
                'media_id' => $mediaId,
            ]);
            return [
                'status_code' => 200,
                'payload' => [
                    'status' => 'processing_running',
                    'message' => 'Video processing already in progress',
                    'media_id' => $mediaId,
                ],
            ];
        }

        $media = $this->store([
            'media' => [
                'name' => $joinedName,
                'overlay_image' => null,
                'capture_second' => $screenshotSecond,
                'camera_type' => $cameraType,
                'is_active' => true,
                'hand_type' => $handType,
            ],
            'players' => $players,
        ]);

        $overlayPath = $this->mergeOverlayImages($imageUrls);
        if ($overlayPath) {
            $this->updateMediaScreenshots($media->id, '/storage/' . $overlayPath);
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
        )->onQueue('video-processing');

        Log::info('Media processing started', [
            'media_id' => $media->id,
            'job_id' => $jobId,
        ]);
        return [
            'status_code' => 200,
            'payload' => [
                'status' => 'processing_started',
                'message' => 'Video processing started',
                'job_id' => $jobId,
                'media_id' => $media->id,
            ],
        ];
    }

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

        $overlayId = (string) Str::uuid();
        $outputPath = "snapshots/overlay_{$overlayId}.png";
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
        $overlayId = (string) Str::uuid();
        $outputPath = storage_path("app/public/media/overlay_image/{$overlayId}.png");

        // $cmd = sprintf(
        //     'ffmpeg -y -i "%s" -ss %d -frames:v 1 -c:v png "%s"',
        //     $inputPath,
        //     $second,
        //     $outputPath
        // );

        $ffmpegBinary = config('laravel-ffmpeg.ffmpeg.binaries') ?? 'ffmpeg';
        $cmd = sprintf(
            '"%s" -y -i "%s" -ss %d -frames:v 1 -c:v png "%s"',
            $ffmpegBinary,
            $inputPath,
            $second,
            $outputPath
        );

        exec($cmd, $output, $status);

        if ($status !== 0) {
            throw new \Exception('FFmpeg screenshot failed');
        }

        return "media/overlay_image/{$overlayId}.png";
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
