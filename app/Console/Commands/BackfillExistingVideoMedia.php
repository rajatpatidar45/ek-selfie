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

class BackfillExistingVideoMedia extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'videos:backfill-existing-media {--dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create media entries for pre-existing files already stored in storage/app/public/videos and videos/mp4';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(MediaService $mediaService)
    {
        $disk = Storage::disk('public');
        $webmFolder = 'videos';
        $mp4Folder = 'videos/mp4';
        $listPath = app_path('Console/Commands/Data/BackfillExistingVideoMediaNames.php');

        if (!file_exists($listPath)) {
            $this->error("Names list not found: {$listPath}");
            return 1;
        }

        $entries = require $listPath;
        if (!is_array($entries)) {
            $this->error("Names list must return an array: {$listPath}");
            return 1;
        }

        $createdMedia = 0;
        $createdAssets = 0;
        $existingMedia = 0;
        $existingAssets = 0;
        $missingWebm = 0;
        $missingMp4 = 0;
        $missingArtist = 0;
        $invalid = 0;
        $defaultNameUpdated = 0;
        $missingArtistNames = [];

        foreach ($entries as $entry) {
            try {
                if (!is_string($entry) || trim($entry) === '') {
                    $invalid++;
                    continue;
                }

                $filename = trim(basename($entry));
                $baseName = pathinfo($filename, PATHINFO_FILENAME);
                if ($baseName === '') {
                    $invalid++;
                    continue;
                }

                $webmPath = "{$webmFolder}/{$baseName}.webm";
                $mp4Path = "{$mp4Folder}/{$baseName}.mp4";

                if (!$disk->exists($webmPath)) {
                    $missingWebm++;
                    Log::warning('videos:backfill-existing-media missing webm', [
                        'media_name' => $baseName,
                        'expected_webm' => $webmPath,
                    ]);
                    continue;
                }

                if (!$disk->exists($mp4Path)) {
                    $missingMp4++;
                    Log::warning('videos:backfill-existing-media missing mp4', [
                        'media_name' => $baseName,
                        'expected_mp4' => $mp4Path,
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

                if ($this->option('dry-run')) {
                    if ($media) {
                        $existingMedia++;
                        if ($media->default_name !== $onlyName) {
                            $defaultNameUpdated++;
                        }

                        if (MediaAsset::where('media_id', $media->id)->exists()) {
                            $existingAssets++;
                        } else {
                            $createdAssets++;
                        }
                    } else {
                        $createdMedia++;
                        $createdAssets++;
                    }
                    continue;
                }

                if ($media) {
                    $existingMedia++;
                } else {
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
                }

                if ($media->default_name !== $onlyName) {
                    $media->update([
                        'default_name' => $onlyName,
                    ]);
                    $defaultNameUpdated++;
                }

                $hasAsset = MediaAsset::where('media_id', $media->id)->exists();
                if ($hasAsset) {
                    $existingAssets++;
                    continue;
                }

                $mediaService->updateVideos([
                    [
                        'job_id' => (string) Str::uuid(),
                        'media_id' => $media->id,
                        'locale' => 'en',
                        'webm' => $webmPath,
                        'mp4' => $mp4Path,
                    ],
                ]);
                $createdAssets++;
            } catch (\Throwable $e) {
                Log::warning('videos:backfill-existing-media failed to process name', [
                    'entry' => $entry,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $summary = "Media created: {$createdMedia}; Assets created: {$createdAssets}; "
            . "Existing media: {$existingMedia}; Existing assets: {$existingAssets}; Default name updated: {$defaultNameUpdated}; "
            . "Missing webm: {$missingWebm}; Missing mp4: {$missingMp4}; Missing artist: {$missingArtist}; Invalid: {$invalid}";

        $this->info($summary);
        Log::info('videos:backfill-existing-media summary', [
            'created_media' => $createdMedia,
            'created_assets' => $createdAssets,
            'existing_media' => $existingMedia,
            'existing_assets' => $existingAssets,
            'default_name_updated' => $defaultNameUpdated,
            'missing_webm' => $missingWebm,
            'missing_mp4' => $missingMp4,
            'missing_artist' => $missingArtist,
            'missing_artist_names' => array_values(array_unique($missingArtistNames)),
            'invalid' => $invalid,
            'list_path' => $listPath,
            'webm_folder' => $webmFolder,
            'mp4_folder' => $mp4Folder,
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
            if (ctype_digit($part)) {
                if (!empty($current)) {
                    $names[] = implode('_', $current);
                    $current = [];
                }
                continue;
            }

            $current[] = $part;
        }

        if (!empty($current)) {
            $names[] = implode('_', $current);
        }

        sort($names);

        return implode('_', $names);
    }
}
