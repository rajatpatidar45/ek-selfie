<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateExistingVideoMediaDefaultName extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'videos:update-existing-media-default-name {--dry-run} {--list=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update default_name for existing media entries using the predefined name list without checking stored video files';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $listPath = $this->option('list') ?: app_path('Console/Commands/Data/UpdateExistingVideoMediaDefaultNameNames.php');

        if (!is_file($listPath)) {
            $this->error("Names list not found: {$listPath}");
            return 1;
        }

        $entries = require $listPath;
        if (!is_array($entries)) {
            $this->error("Names list must return an array: {$listPath}");
            return 1;
        }

        $existingMedia = 0;
        $missingMedia = 0;
        $defaultNameUpdated = 0;
        $invalid = 0;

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

                $onlyName = $this->extractOnlyNameFromBase($baseName);
                $media = Media::where('name', $baseName)->first();

                if (!$media) {
                    $missingMedia++;
                    Log::info('videos:update-existing-media-default-name media not found', [
                        'media_name' => $baseName,
                    ]);
                    continue;
                }

                $existingMedia++;

                if ($media->default_name === $onlyName) {
                    continue;
                }

                if (!$this->option('dry-run')) {
                    $media->update([
                        'default_name' => $onlyName,
                    ]);
                }

                $defaultNameUpdated++;
            } catch (\Throwable $e) {
                Log::warning('videos:update-existing-media-default-name failed to process name', [
                    'entry' => $entry,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $summary = "Existing media: {$existingMedia}; Default name updated: {$defaultNameUpdated}; Missing media: {$missingMedia}; Invalid: {$invalid}";

        $this->info($summary);
        Log::info('videos:update-existing-media-default-name summary', [
            'existing_media' => $existingMedia,
            'default_name_updated' => $defaultNameUpdated,
            'missing_media' => $missingMedia,
            'invalid' => $invalid,
            'list_path' => $listPath,
            'dry_run' => (bool) $this->option('dry-run'),
        ]);

        return 0;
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
