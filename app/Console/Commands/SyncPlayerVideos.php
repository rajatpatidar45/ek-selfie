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
        $folder = 'player_videos';

        if (!$disk->exists($folder)) {
            $this->warn("Folder not found: {$folder}");
            return 0;
        }

        $files = $disk->files($folder);
        if (empty($files)) {
            $this->info('No files found.');
            return 0;
        }

        $created = 0;
        $skipped = 0;
        $missingArtist = 0;
        $invalid = 0;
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

            $url = "player_videos/{$filename}";
            if (Video::where('url', $url)->exists()) {
                $skipped++;
                continue;
            }

            if (!$this->option('dry-run')) {
                Video::create([
                    'name' => $name,
                    'position' => $position,
                    'url' => $url,
                    'artist_id' => $artistId,
                ]);
            }

            $created++;
        }

        $summary = "Created: {$created}; Skipped: {$skipped}; Missing artist: {$missingArtist}; Invalid: {$invalid}";
        $this->info($summary);
        Log::info('videos:sync-player-folder summary', [
            'created' => $created,
            'skipped' => $skipped,
            'missing_artist' => $missingArtist,
            'missing_artist_names' => array_values(array_unique($missingArtistNames)),
            'invalid' => $invalid,
            'folder' => $folder,
            'dry_run' => (bool) $this->option('dry-run'),
        ]);

        return 0; 
    }
}
