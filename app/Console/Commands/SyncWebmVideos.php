<?php

namespace App\Console\Commands;

use App\Models\Artist;
use App\Models\Media;
use App\Models\MediaAsset;
use App\Services\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SyncWebmVideos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'videos:sync-webm-folder {--dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create media entries for files found in storage/app/public/webm_videos';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(MediaService $mediaService)
    {
        $disk = Storage::disk('public');
        $sourceFolder = 'webm_videos';
        $targetFolder = 'videos';

        if (!$disk->exists($sourceFolder)) {
            $this->warn("Folder not found: {$sourceFolder}");
            return 0;
        }

        $files = $disk->files($sourceFolder);
        if (empty($files)) {
            $this->info('No files found.');
            return 0;
        }

        $disk->makeDirectory($targetFolder);

        $createdMedia = 0;
        $createdAssets = 0;
        $skipped = 0;
        $missingArtist = 0;
        $invalid = 0;
        $moved = 0;
        $targetReplaced = 0;
        $missingArtistNames = [];

        foreach ($files as $path) {
            try {
                $filename = pathinfo($path, PATHINFO_BASENAME);
                if (!preg_match('/\.webm$/i', $filename)) {
                    $invalid++;
                    continue;
                }

                $baseName = pathinfo($filename, PATHINFO_FILENAME);
                $players = $this->parsePlayersFromFilename($baseName);
                if (empty($players)) {
                    $invalid++;
                    continue;
                }

                $playerRecords = [];
                $missingForFile = [];

                foreach ($players as $player) {
                    $artistId = Artist::where('name', $player['name'])->value('id');
                    if (!$artistId) {
                        $missingForFile[] = $player['name'];
                        continue;
                    }

                    $playerRecords[] = [
                        'id' => $artistId,
                        'name' => $player['name'],
                        'position' => $player['position'],
                    ];
                }

                $cameraSettings = $this->resolveCameraSettings($players);
                if ($cameraSettings === null) {
                    $invalid++;
                    continue;
                }

                if (!empty($missingForFile)) {
                    $missingArtist++;
                    $missingArtistNames = array_merge($missingArtistNames, $missingForFile);
                    continue;
                }

                $media = Media::where('name', $baseName)->first();

                if (!$media && !$this->option('dry-run')) {
                    $handType = $this->resolveHandType($players);
                    $media = $mediaService->store([
                        'media' => [
                            'name' => $baseName,
                            'asset_type' => 'video',
                            'overlay_image' => null,
                            'capture_second' => $cameraSettings['capture_second'],
                            'camera_type' => $cameraSettings['camera_type'],
                            'is_active' => true,
                            'hand_type' => $handType,
                        ],
                        'players' => $playerRecords,
                    ]);
                    $createdMedia++;
                } elseif (!$media) {
                    $createdMedia++;
                }

                if ($media) {
                    $targetPath = "{$targetFolder}/{$filename}";
                    $hasAsset = MediaAsset::where('media_id', $media->id)->exists();

                    if ($hasAsset) {
                        $skipped++;
                        continue;
                    }

                    $targetReady = false;

                    if (!$this->option('dry-run')) {
                        $replaceCandidate = false;
                        if ($disk->exists($targetPath)) {
                            if (!$disk->delete($targetPath)) {
                                Log::warning('videos:sync-webm-folder failed to delete existing target', [
                                    'source_path' => $path,
                                    'target_path' => $targetPath,
                                ]);
                                continue;
                            }
                            $replaceCandidate = true;
                        }

                        if ($disk->move($path, $targetPath)) {
                            $targetReady = true;
                            if ($replaceCandidate) {
                                $targetReplaced++;
                            }
                        } else {
                            $targetReady = false;
                        }
                    }

                    if ($this->option('dry-run')) {
                        $createdAssets++;
                    } elseif ($targetReady) {
                        try {
                            $mediaService->updateVideos([
                                [
                                    'job_id' => (string) Str::uuid(),
                                    'media_id' => $media->id,
                                    'locale' => 'en',
                                    'webm' => $targetPath,
                                    'mp4' => null,
                                ],
                            ]);
                            $createdAssets++;
                            $moved++;
                        } catch (\Throwable $e) {
                            if ($disk->exists($targetPath) && !$disk->exists($path)) {
                                $disk->move($targetPath, $path);
                            }
                            Log::warning('videos:sync-webm-folder failed to create asset after move', [
                                'media_id' => $media->id,
                                'source_path' => $path,
                                'target_path' => $targetPath,
                                'message' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('videos:sync-webm-folder failed to process file', [
                    'source_path' => $path,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $summary = "Media created: {$createdMedia}; Assets created: {$createdAssets}; "
            . "Moved: {$moved}; Target replaced: {$targetReplaced}; Skipped: {$skipped}; "
            . "Missing artist: {$missingArtist}; Invalid: {$invalid}";

        $this->info($summary);
        Log::info('videos:sync-webm-folder summary', [
            'created_media' => $createdMedia,
            'created_assets' => $createdAssets,
            'moved' => $moved,
            'target_replaced' => $targetReplaced,
            'skipped' => $skipped,
            'missing_artist' => $missingArtist,
            'missing_artist_names' => array_values(array_unique($missingArtistNames)),
            'invalid' => $invalid,
            'source_folder' => $sourceFolder,
            'target_folder' => $targetFolder,
            'dry_run' => (bool) $this->option('dry-run'),
        ]);

        return 0;
    }

    private function parsePlayersFromFilename(string $baseName): array
    {
        $parts = explode('_', $baseName);
        $players = [];
        $currentNameParts = [];

        foreach ($parts as $part) {
            if ($part === '') {
                return [];
            }

            if (ctype_digit($part)) {
                if (empty($currentNameParts)) {
                    return [];
                }

                $players[] = [
                    'name' => implode('_', $currentNameParts),
                    'position' => (int) $part,
                ];
                $currentNameParts = [];
                continue;
            }

            $currentNameParts[] = $part;
        }

        if (!empty($currentNameParts)) {
            return [];
        }

        return $players;
    }

    private function resolveCameraSettings(array $players): ?array
    {
        $positions = array_column($players, 'position');
        if (empty($positions)) {
            return null;
        }

        $portraitPositions = [1, 2, 3, 4];
        $selfiePositions = [5, 6];

        $hasPortrait = count(array_intersect($positions, $portraitPositions)) > 0;
        $hasSelfie = count(array_intersect($positions, $selfiePositions)) > 0;

        if ($hasSelfie) {
            return [
                'camera_type' => 'selfie',
                'capture_second' => 11,
            ];
        }

        if ($hasPortrait) {
            return [
                'camera_type' => 'portrait',
                'capture_second' => 11,
            ];
        }

        return null;
    }

    private function resolveHandType(array $players): ?string
    {
        $positions = array_column($players, 'position');
        if (in_array(5, $positions, true)) {
            return 'right';
        }
        if (in_array(6, $positions, true)) {
            return 'left';
        }

        return null;
    }
}
