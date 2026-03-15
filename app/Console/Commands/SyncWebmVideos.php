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
        $mp4SourceFolder = 'mp4_videos';
        $targetFolder = 'videos';
        $mp4TargetFolder = 'videos/mp4';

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
        $disk->makeDirectory($mp4TargetFolder);

        $createdMedia = 0;
        $createdAssets = 0;
        $skipped = 0;
        $missingArtist = 0;
        $missingMp4 = 0;
        $invalid = 0;
        $moved = 0;
        $targetReplaced = 0;
        $defaultNameUpdated = 0;
        $missingArtistNames = [];

        foreach ($files as $path) {
            try {
                $filename = pathinfo($path, PATHINFO_BASENAME);
                if (!preg_match('/\.webm$/i', $filename)) {
                    $invalid++;
                    continue;
                }

                $baseName = pathinfo($filename, PATHINFO_FILENAME);
                $mp4Filename = $baseName . '.mp4';
                $sourceMp4Candidates = [
                    "{$sourceFolder}/{$mp4Filename}",
                    "{$mp4SourceFolder}/{$mp4Filename}",
                ];
                $sourceMp4Path = null;
                foreach ($sourceMp4Candidates as $candidate) {
                    if ($disk->exists($candidate)) {
                        $sourceMp4Path = $candidate;
                        break;
                    }
                }

                if (!$sourceMp4Path) {
                    $missingMp4++;
                    Log::warning('videos:sync-webm-folder missing matching mp4', [
                        'source_webm_path' => $path,
                        'expected_mp4' => $sourceMp4Candidates,
                    ]);
                    continue;
                }

                $onlyName = $this->extractOnlyNameFromBase($baseName);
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
                            'default_name' => $onlyName,
                        ],
                        'players' => $playerRecords,
                    ]);
                    $createdMedia++;
                } elseif (!$media) {
                    $createdMedia++;
                }

                if ($media) {
                    if (!$this->option('dry-run') && $media->default_name !== $onlyName) {
                        $media->update([
                            'default_name' => $onlyName,
                        ]);
                        $defaultNameUpdated++;
                    }

                    $targetPath = "{$targetFolder}/{$filename}";
                    $targetMp4Path = "{$mp4TargetFolder}/{$mp4Filename}";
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

                        if ($disk->exists($targetMp4Path)) {
                            if (!$disk->delete($targetMp4Path)) {
                                Log::warning('videos:sync-webm-folder failed to delete existing mp4 target', [
                                    'source_path' => $sourceMp4Path,
                                    'target_path' => $targetMp4Path,
                                ]);
                                continue;
                            }
                            $replaceCandidate = true;
                        }

                        $webmMoved = $disk->move($path, $targetPath);
                        $mp4Moved = false;
                        if ($webmMoved) {
                            $mp4Moved = $disk->move($sourceMp4Path, $targetMp4Path);
                        }

                        if ($webmMoved && $mp4Moved) {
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
                                    'mp4' => $targetMp4Path,
                                ],
                            ]);
                            $createdAssets++;
                            $moved++;
                        } catch (\Throwable $e) {
                            Log::warning('videos:sync-webm-folder failed to create asset after move', [
                                'media_id' => $media->id,
                                'source_path' => $path,
                                'target_path' => $targetPath,
                                'source_mp4_path' => $sourceMp4Path,
                                'target_mp4_path' => $targetMp4Path,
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
            . "Moved: {$moved}; Target replaced: {$targetReplaced}; Default name updated: {$defaultNameUpdated}; Skipped: {$skipped}; "
            . "Missing artist: {$missingArtist}; Missing mp4: {$missingMp4}; Invalid: {$invalid}";

        $this->info($summary);
        Log::info('videos:sync-webm-folder summary', [
            'created_media' => $createdMedia,
            'created_assets' => $createdAssets,
            'moved' => $moved,
            'target_replaced' => $targetReplaced,
            'default_name_updated' => $defaultNameUpdated,
            'skipped' => $skipped,
            'missing_artist' => $missingArtist,
            'missing_artist_names' => array_values(array_unique($missingArtistNames)),
            'missing_mp4' => $missingMp4,
            'invalid' => $invalid,
            'source_folder' => $sourceFolder,
            'mp4_source_folder' => $mp4SourceFolder,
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

    private function extractOnlyNameFromBase(string $baseName): string
    {
        $parts = explode('_', $baseName);

        $names = [];
        $current = [];

        foreach ($parts as $part) {

            // If numeric â†’ it is position marker
            if (ctype_digit($part)) {
                if (!empty($current)) {
                    $names[] = implode('_', $current);
                    $current = [];
                }
                continue;
            }

            // Otherwise part of name slug
            $current[] = $part;
        }

        // Safety: in case string doesn't end with number
        if (!empty($current)) {
            $names[] = implode('_', $current);
        }

        sort($names);

        return implode('_', $names);
    }

}

