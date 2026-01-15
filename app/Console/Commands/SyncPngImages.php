<?php

namespace App\Console\Commands;

use App\Models\Video;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SyncPngImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'videos:sync-png-images {--dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Attach images from storage/app/public/png_images to video records';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $disk = Storage::disk('public');
        $sourceFolder = 'png_images';
        $targetFolder = 'images';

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

        $updated = 0;
        $skipped = 0;
        $missingVideo = 0;
        $invalid = 0;
        $moved = 0;
        $targetReplaced = 0;
        $missingVideoNames = [];

        foreach ($files as $path) {
            $filename = pathinfo($path, PATHINFO_BASENAME);

            if (!preg_match('/^(.+)_([0-9]+)\.png$/i', $filename, $matches)) {
                $invalid++;
                continue;
            }

            $name = $matches[1];
            $position = $matches[2];

            $video = Video::where('name', $name)
                ->where('position', $position)
                ->first();

            if (!$video) {
                $missingVideo++;
                $missingVideoNames[] = "{$name}_{$position}";
                continue;
            }

            if (!empty($video->image_url)) {
                $skipped++;
                continue;
            }

            $targetPath = "{$targetFolder}/{$filename}";

            if (!$this->option('dry-run')) {
                if ($disk->exists($targetPath)) {
                    $disk->delete($targetPath);
                    $targetReplaced++;
                }

                if ($disk->move($path, $targetPath)) {
                    $moved++;
                }

                if ($video->image_url !== $targetPath) {
                    $video->image_url = $targetPath;
                    $video->save();
                    $updated++;
                } else {
                    $skipped++;
                }
            } else {
                $updated++;
            }
        }

        $summary = "Updated: {$updated}; Moved: {$moved}; Target replaced: {$targetReplaced}; "
            . "Skipped: {$skipped}; Missing video: {$missingVideo}; Invalid: {$invalid}";

        $this->info($summary);
        Log::info('videos:sync-png-images summary', [
            'updated' => $updated,
            'moved' => $moved,
            'target_replaced' => $targetReplaced,
            'skipped' => $skipped,
            'missing_video' => $missingVideo,
            'missing_video_names' => array_values(array_unique($missingVideoNames)),
            'invalid' => $invalid,
            'source_folder' => $sourceFolder,
            'target_folder' => $targetFolder,
            'dry_run' => (bool) $this->option('dry-run'),
        ]);

        return 0;
    }
}
