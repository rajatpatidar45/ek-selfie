<?php

namespace App\Console\Commands;

use App\Models\Artist;
use App\Models\Video;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SyncPlayerVideos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'videos:sync-player-folder {--dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create video entries for files found in storage/app/public/player_videos';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $disk = Storage::disk('public');
        $sourceFolder = 'mov_videos';
        $targetFolder = 'player_videos';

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

        $created = 0;
        $skipped = 0;
        $missingArtist = 0;
        $invalid = 0;
        $moved = 0;
        $targetExists = 0;
        $createFailed = 0;
        $moveFailed = 0;
        $rolledBack = 0;
        $missingArtistNames = [];

        foreach ($files as $path) {
            $filename = pathinfo($path, PATHINFO_BASENAME);

            if (!preg_match('/^(.+)_([0-9]+)\.mov$/i', $filename, $matches)) {
                $invalid++;
                continue;
            }

            $name = $matches[1];
            $position = $matches[2];

            $artistId = Artist::where('name', $name)->value('id');
            if (!$artistId) {
                $missingArtist++;
                $missingArtistNames[] = $name;
                continue;
            }

            $targetPath = "{$targetFolder}/{$filename}";
            if ($disk->exists($targetPath)) {
                $targetExists++;
                continue;
            }

            $url = "{$targetFolder}/{$filename}";
            if (Video::where('url', $url)->exists()) {
                $skipped++;
                continue;
            } else {
                $video = null;
                if ($this->option('dry-run')) {
                    $created++;
                } else {
                    try {
                        $video = Video::create([
                            'name' => $name,
                            'position' => $position,
                            'url' => $url,
                            'artist_id' => $artistId,
                        ]);
                        $created++;
                    } catch (\Throwable $e) {
                        $createFailed++;
                        Log::warning('videos:sync-player-folder create failed', [
                            'filename' => $filename,
                            'name' => $name,
                            'position' => $position,
                            'artist_id' => $artistId,
                            'error' => $e->getMessage(),
                        ]);
                        continue;
                    }
                }
            }

            if (!$this->option('dry-run')) {
                if ($disk->move($path, $targetPath)) {
                    $moved++;
                } else {
                    $moveFailed++;
                    if (isset($video) && $video) {
                        $video->delete();
                        $created--;
                        $rolledBack++;
                    }
                }
            } else {
                if ($disk->exists($targetPath)) {
                    $targetExists++;
                } else {
                    $moved++;
                }
            }
        }

        $summary = "Created: {$created}; Moved: {$moved}; Target exists: {$targetExists}; "
            . "Skipped: {$skipped}; Missing artist: {$missingArtist}; Invalid: {$invalid}; "
            . "Create failed: {$createFailed}; Move failed: {$moveFailed}; Rolled back: {$rolledBack}";
        $this->info($summary);
        Log::info('videos:sync-player-folder summary', [
            'created' => $created,
            'moved' => $moved,
            'target_exists' => $targetExists,
            'skipped' => $skipped,
            'missing_artist' => $missingArtist,
            'missing_artist_names' => array_values(array_unique($missingArtistNames)),
            'invalid' => $invalid,
            'create_failed' => $createFailed,
            'move_failed' => $moveFailed,
            'rolled_back' => $rolledBack,
            'source_folder' => $sourceFolder,
            'target_folder' => $targetFolder,
            'dry_run' => (bool) $this->option('dry-run'),
        ]);

        return 0; 
    }
}
