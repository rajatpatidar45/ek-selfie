<?php

namespace App\Services;

use App\Models\Artist;
use App\Models\Video;
use Illuminate\Http\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ArtistVideoUploadService
{
    private const STORAGE_DIRECTORY = 'player_videos';
    private const IMAGE_DIRECTORY = 'images';
    public function extractUploadedVideos(Request $request): array
    {
        $videoFiles = $request->file('videos', []);
        if (empty($videoFiles)) {
            return [];
        }

        if (!is_array($videoFiles)) {
            return [$videoFiles];
        }

        return $videoFiles;
    }

    public function extractUploadedImages(Request $request): array
    {
        $imageFiles = $request->file('images', []);
        if (empty($imageFiles)) {
            return [];
        }

        if (!is_array($imageFiles)) {
            return [$imageFiles];
        }

        return $imageFiles;
    }

    public function mapVideoFilesToPositions(array $videoFiles): array|string
    {
        if (empty($videoFiles)) {
            return [];
        }

        $positionedVideos = [];
        foreach ($videoFiles as $file) {
            if (!$file) {
                continue;
            }

            $extension = strtolower((string) pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
            if ($extension !== 'mov') {
                return 'Use filenames 1.mov to 6.mov to map positions 1 to 6.';
            }

            $basename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $basename = trim($basename ?? '');
            if (!ctype_digit($basename)) {
                return 'Use filenames 1.mov to 6.mov to map positions 1 to 6.';
            }

            $position = (int) $basename;
            if ($position < 1 || $position > 6) {
                return 'Use filenames 1.mov to 6.mov to map positions 1 to 6.';
            }

            if (array_key_exists($position, $positionedVideos)) {
                return 'Only one file per position is allowed. Please upload unique names 1 to 6.';
            }

            $positionedVideos[$position] = $file;
        }

        return $positionedVideos;
    }

    public function mapImageFilesToPositions(array $imageFiles): array|string
    {
        if (empty($imageFiles)) {
            return [];
        }

        $positionedImages = [];
        foreach ($imageFiles as $file) {
            if (!$file) {
                continue;
            }

            $extension = strtolower((string) pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
            if ($extension !== 'png') {
                return 'Use filenames 1.png to 6.png to map positions 1 to 6.';
            }

            $basename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $basename = trim($basename ?? '');
            if (!ctype_digit($basename)) {
                return 'Use filenames 1.png to 6.png to map positions 1 to 6.';
            }

            $position = (int) $basename;
            if ($position < 1 || $position > 6) {
                return 'Use filenames 1.png to 6.png to map positions 1 to 6.';
            }

            if (array_key_exists($position, $positionedImages)) {
                return 'Only one file per position is allowed. Please upload unique names 1 to 6.';
            }

            $positionedImages[$position] = $file;
        }

        return $positionedImages;
    }

    public function normalizeName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/', '_', $name);
        return strtolower($name ?? '');
    }

    public function createArtistVideo(Artist $artist, string $normalizedName, int $position, $file, $imageFile = null, array $context = []): ?string
    {
        $disk = Storage::disk('public');
        $videoPath = $this->buildVideoUrl($normalizedName, $position);
        if ($disk->exists($videoPath)) {
            return "Video file already exists on the server for position {$position}.";
        }

        $imagePath = $this->buildVideoImageUrl($normalizedName, $position);
        $inputPath = $file->getRealPath();
        if (!$inputPath || !is_file($inputPath)) {
            return 'Uploaded video file is not available.';
        }
        // try {
        //     $imageTempPath = $this->extractVideoPng($file, $context + ['position' => $position]);
        // } catch (\Throwable $exception) {
        //     Log::error('Artist video image extraction failed', $context + [
        //         'position' => $position,
        //         'error' => $exception->getMessage(),
        //     ]);
        //     return 'Video image extraction failed. Please try again.';
        // }

        // try {
        //     $compressedPath = $this->compressVideoFile($file, $context + ['position' => $position]);
        // } catch (\Throwable $exception) {
        //     if (!empty($imageTempPath) && is_file($imageTempPath)) {
        //         @unlink($imageTempPath);
        //     }
        //     Log::error('Artist video compression failed', $context + [
        //         'position' => $position,
        //         'error' => $exception->getMessage(),
        //     ]);
        //     return 'Video compression failed. Please try again.';
        // }
        $imageTempPath = null;
        $compressedPath = $inputPath;
        $disk->makeDirectory(self::STORAGE_DIRECTORY);
        Log::info('Artist video upload started', $context + [
            'position' => $position,
            'target' => $videoPath,
        ]);
        $storedPath = $disk->putFileAs(self::STORAGE_DIRECTORY, new File($compressedPath), basename($videoPath));
        if ($compressedPath !== $inputPath && is_file($compressedPath)) {
            @unlink($compressedPath);
        }
        if (!$storedPath) {
            if (!empty($imageTempPath) && is_file($imageTempPath)) {
                @unlink($imageTempPath);
            }
            Log::error('Artist video upload failed', $context + [
                'position' => $position,
                'target' => $videoPath,
            ]);
            return "Video upload failed for position {$position}. Please try again.";
        }

        $imageStoredPath = null;
        if ($imageFile) {
            $imageStoredPath = $this->storeUploadedImage($disk, $imageFile, $imagePath, $context + [
                'position' => $position,
            ]);
            if (!$imageStoredPath) {
                if ($disk->exists($videoPath)) {
                    $disk->delete($videoPath);
                }
                Log::error('Artist video image upload failed', $context + [
                    'position' => $position,
                    'target' => $imagePath,
                ]);
                return 'Video image upload failed. Please try again.';
            }
            Log::info('Artist video image upload finished', $context + [
                'position' => $position,
                'target' => $imageStoredPath,
            ]);
        }

        try {
            Video::create([
                'name' => $normalizedName,
                'position' => $position,
                'url' => $videoPath,
                'image_url' => $imageStoredPath,
                'artist_id' => $artist->id,
            ]);
        } catch (\Throwable $exception) {
            if ($disk->exists($videoPath)) {
                $disk->delete($videoPath);
            }
            Log::error('Artist video database insert failed', $context + [
                'position' => $position,
                'target' => $videoPath,
                'error' => $exception->getMessage(),
            ]);
            throw $exception;
        }

        Log::info('Artist video upload finished', $context + [
            'position' => $position,
            'target' => $videoPath,
        ]);
        return null;
    }

    public function replaceArtistVideo(Video $video, $file, $imageFile = null, array $context = []): array
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory(self::STORAGE_DIRECTORY);
        $imagePath = $this->buildVideoImageUrl(
            $video->name ?? $this->normalizeName($video->artist?->name ?? ''),
            (int) $video->position
        );
        $inputPath = $file->getRealPath();
        if (!$inputPath || !is_file($inputPath)) {
            return [
                'error' => 'Uploaded video file is not available.',
                'replaced' => false,
            ];
        }
        $imageTempPath = null;
        $compressedPath = $inputPath;
        // try {
        //     $imageTempPath = $this->extractVideoPng($file, $context + ['position' => $video->position]);
        // } catch (\Throwable $exception) {
        //     Log::error('Artist video image extraction failed', $context + [
        //         'position' => $video->position,
        //         'video_id' => $video->id,
        //         'error' => $exception->getMessage(),
        //     ]);
        //     return [
        //         'error' => 'Video image extraction failed. Please try again.',
        //         'replaced' => false,
        //     ];
        // }

        // try {
        //     $compressedPath = $this->compressVideoFile($file, $context + ['position' => $video->position]);
        // } catch (\Throwable $exception) {
        //     if (!empty($imageTempPath) && is_file($imageTempPath)) {
        //         @unlink($imageTempPath);
        //     }
        //     Log::error('Artist video compression failed', $context + [
        //         'position' => $video->position,
        //         'video_id' => $video->id,
        //         'error' => $exception->getMessage(),
        //     ]);
        //     return [
        //         'error' => 'Video compression failed. Please try again.',
        //         'replaced' => false,
        //     ];
        // }
        $tempFilename = 'tmp_' . uniqid('video_', true) . '.mov';
        Log::info('Artist video temp upload started', $context + [
            'position' => $video->position,
            'video_id' => $video->id,
            'temp' => $tempFilename,
        ]);
        $storedPath = $disk->putFileAs(self::STORAGE_DIRECTORY, new File($compressedPath), $tempFilename);
        if ($compressedPath !== $inputPath && is_file($compressedPath)) {
            @unlink($compressedPath);
        }
        if (!$storedPath) {
            if (!empty($imageTempPath) && is_file($imageTempPath)) {
                @unlink($imageTempPath);
            }
            Log::error('Artist video temp upload failed', $context + [
                'position' => $video->position,
                'video_id' => $video->id,
                'temp' => $tempFilename,
            ]);
            return [
                'error' => "Video upload failed for position {$video->position}. Please try again.",
                'replaced' => false,
            ];
        }

        $tempVideoPath = self::STORAGE_DIRECTORY . '/' . $tempFilename;
        $finalPath = $this->buildVideoUrl(
            $video->name ?? $this->normalizeName($video->artist?->name ?? ''),
            (int) $video->position
        );

        $backupPath = null;
        if ($disk->exists($finalPath)) {
            $backupPath = $finalPath . '.bak_' . uniqid('', true);
            $disk->move($finalPath, $backupPath);
        }

        $moved = $disk->move($tempVideoPath, $finalPath);
        if (!$moved) {
            if ($disk->exists($tempVideoPath)) {
                $disk->delete($tempVideoPath);
            }
            if ($backupPath && $disk->exists($backupPath)) {
                $disk->move($backupPath, $finalPath);
            }
            if (!empty($imageTempPath) && is_file($imageTempPath)) {
                @unlink($imageTempPath);
            }
            Log::error('Artist video replace failed', $context + [
                'position' => $video->position,
                'video_id' => $video->id,
                'final' => $finalPath,
            ]);
            return [
                'error' => "Video upload failed for position {$video->position}. Please try again.",
                'replaced' => false,
            ];
        }

        if ($backupPath && $disk->exists($backupPath)) {
            $disk->delete($backupPath);
        }

        $imageStoredPath = null;
        if ($imageFile) {
            $imageStoredPath = $this->storeUploadedImage($disk, $imageFile, $imagePath, $context + [
                'position' => $video->position,
                'video_id' => $video->id,
            ]);
            if (!$imageStoredPath) {
                Log::error('Artist video image upload failed', $context + [
                    'position' => $video->position,
                    'video_id' => $video->id,
                    'target' => $imagePath,
                ]);
                return [
                    'error' => 'Video image upload failed. Please try again.',
                    'replaced' => false,
                ];
            }
            Log::info('Artist video image upload finished', $context + [
                'position' => $video->position,
                'video_id' => $video->id,
                'target' => $imageStoredPath,
            ]);
        }

        $video->update([
            'url' => $finalPath,
            'image_url' => $imageStoredPath ? $imagePath : $video->image_url,
        ]);

        $oldUrl = $video->url;
        $oldImageUrl = $video->image_url;
        $newImageUrl = $imageStoredPath ? $imagePath : $video->image_url;
        $activity = activity()
            ->performedOn($video)
            ->event('updated')
            ->withProperties([
                'old' => [
                    'url' => $oldUrl ?? 'old_video_replaced',
                    'image_url' => $oldImageUrl ?? '-',
                    'position' => $video->position,
                ],
                'attributes' => [
                    'url' => $finalPath ?? 'new_video_uploaded',
                    'image_url' => $newImageUrl ?? '-',
                    'position' => $video->position,
                ],
            ]);
        if (Auth::check()) {
            $activity->causedBy(Auth::user());
        }
        $activity->log('video_replaced');

        Log::info('Artist video replace finished', $context + [
            'position' => $video->position,
            'video_id' => $video->id,
            'final' => $finalPath,
        ]);
        return [
            'error' => null,
            'replaced' => true,
        ];
    }

    public function updateArtistVideoImage(Video $video, $imageFile, array $context = []): array
    {
        if (!$imageFile) {
            return [
                'error' => 'No image file provided.',
                'updated' => false,
            ];
        }

        $disk = Storage::disk('public');
        $imagePath = $this->buildVideoImageUrl(
            $video->name ?? $this->normalizeName($video->artist?->name ?? ''),
            (int) $video->position
        );

        $imageStoredPath = $this->storeUploadedImage($disk, $imageFile, $imagePath, $context + [
            'position' => $video->position,
            'video_id' => $video->id,
        ]);
        if (!$imageStoredPath) {
            Log::error('Artist video image upload failed', $context + [
                'position' => $video->position,
                'video_id' => $video->id,
                'target' => $imagePath,
            ]);
            return [
                'error' => 'Video image upload failed. Please try again.',
                'updated' => false,
            ];
        }

        $video->update([
            'image_url' => $imagePath,
        ]);

        Log::info('Artist video image upload finished', $context + [
            'position' => $video->position,
            'video_id' => $video->id,
            'target' => $imageStoredPath,
        ]);

        return [
            'error' => null,
            'updated' => true,
        ];
    }

    private function buildVideoUrl(string $normalizedName, int $position): string
    {
        return self::STORAGE_DIRECTORY . '/' . $normalizedName . '_' . $position . '.mov';
    }

    private function buildVideoImageUrl(string $normalizedName, int $position): string
    {
        return self::IMAGE_DIRECTORY . '/' . $normalizedName . '_' . $position . '.png';
    }

    // private function compressVideoFile($file, array $context = []): string
    // {
    //     $inputPath = $file->getRealPath();
    //     if (!$inputPath || !is_file($inputPath)) {
    //         throw new \RuntimeException('Uploaded video file is not available for compression.');
    //     }

    //     $tempDir = Storage::disk('local')->path('tmp');
    //     if (!is_dir($tempDir)) {
    //         Storage::disk('local')->makeDirectory('tmp');
    //     }

    //     $outputPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('compressed_', true) . '.mov';
    //     $ffmpegBinary = config('laravel-ffmpeg.ffmpeg.binaries')
    //         ?? config('ffmpeg.ffmpeg.binaries')
    //         ?? 'ffmpeg';

    //     $command = [
    //         $ffmpegBinary,
    //         '-y',
    //         '-i',
    //         $inputPath,
    //         '-map',
    //         '0:v:0',
    //         '-vf',
    //         'scale=700:-2',
    //         '-c:v',
    //         'prores_ks',
    //         '-profile:v',
    //         '4',
    //         '-pix_fmt',
    //         'yuva444p12le',
    //         '-an',
    //         $outputPath,
    //     ];

    //     $process = new Process($command);
    //     $process->setTimeout(0);
    //     $start = microtime(true);
    //     Log::info('Artist video compression started', $context + [
    //         'input' => $inputPath,
    //         'output' => $outputPath,
    //     ]);
    //     $process->run();

    //     if (!$process->isSuccessful()) {
    //         Log::error('Artist video compression failed', $context + [
    //             'input' => $inputPath,
    //             'output' => $outputPath,
    //             'error' => $process->getErrorOutput(),
    //         ]);
    //         throw new \RuntimeException('ffmpeg compression failed: ' . $process->getErrorOutput());
    //     }

    //     if (!is_file($outputPath)) {
    //         throw new \RuntimeException('Compressed video output not found.');
    //     }

    //     Log::info('Artist video compression finished', $context + [
    //         'input' => $inputPath,
    //         'output' => $outputPath,
    //         'duration_ms' => (int) round((microtime(true) - $start) * 1000),
    //     ]);
    //     @unlink($inputPath);
    //     return $outputPath;
    // }

    // private function extractVideoPng($file, array $context = []): string
    // {
    //     $inputPath = $file->getRealPath();
    //     if (!$inputPath || !is_file($inputPath)) {
    //         throw new \RuntimeException('Uploaded video file is not available for image extraction.');
    //     }

    //     $tempDir = Storage::disk('local')->path('tmp');
    //     if (!is_dir($tempDir)) {
    //         Storage::disk('local')->makeDirectory('tmp');
    //     }

    //     $outputPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('frame_', true) . '.png';
    //     $ffmpegBinary = config('laravel-ffmpeg.ffmpeg.binaries')
    //         ?? config('ffmpeg.ffmpeg.binaries')
    //         ?? 'ffmpeg';

    //     $command = [
    //         $ffmpegBinary,
    //         '-y',
    //         '-i',
    //         $inputPath,
    //         '-ss',
    //         '8',
    //         '-frames:v',
    //         '1',
    //         '-c:v',
    //         'png',
    //         $outputPath,
    //     ];

    //     $process = new Process($command);
    //     $process->setTimeout(0);
    //     $start = microtime(true);
    //     Log::info('Artist video image extraction started', $context + [
    //         'input' => $inputPath,
    //         'output' => $outputPath,
    //     ]);
    //     $process->run();

    //     if (!$process->isSuccessful()) {
    //         Log::error('Artist video image extraction failed', $context + [
    //             'input' => $inputPath,
    //             'output' => $outputPath,
    //             'error' => $process->getErrorOutput(),
    //         ]);
    //         throw new \RuntimeException('ffmpeg image extraction failed: ' . $process->getErrorOutput());
    //     }

    //     if (!is_file($outputPath)) {
    //         throw new \RuntimeException('Extracted image output not found.');
    //     }

    //     Log::info('Artist video image extraction finished', $context + [
    //         'input' => $inputPath,
    //         'output' => $outputPath,
    //         'duration_ms' => (int) round((microtime(true) - $start) * 1000),
    //     ]);

    //     return $outputPath;
    // }

    private function storeUploadedImage($disk, $file, string $imagePath, array $context = []): ?string
    {
        if (!$file) {
            return null;
        }

        $inputPath = $file->getRealPath();
        if (!$inputPath || !is_file($inputPath)) {
            Log::error('Artist video image upload input missing', $context + [
                'temp' => $inputPath,
                'target' => $imagePath,
            ]);
            return null;
        }

        return $this->storeExtractedImage($disk, $inputPath, $imagePath, $context);
    }

    private function storeExtractedImage($disk, ?string $imageTempPath, string $imagePath, array $context = []): ?string
    {
        try {
            if (empty($imageTempPath) || !is_file($imageTempPath)) {
                Log::error('Artist video image temp file missing', $context + [
                    'temp' => $imageTempPath,
                    'target' => $imagePath,
                ]);
                return null;
            }

            $disk->makeDirectory(self::IMAGE_DIRECTORY);
            $imageDirPath = $disk->path(self::IMAGE_DIRECTORY);
            Log::info('Artist video image temp info', $context + [
                'temp' => $imageTempPath,
                'temp_readable' => is_readable($imageTempPath),
                'temp_size' => @filesize($imageTempPath),
                'image_dir' => $imageDirPath,
                'image_dir_writable' => is_writable($imageDirPath),
            ]);
            $tempFilename = 'tmp_' . uniqid('image_', true) . '.png';
            $tempStoragePath = self::IMAGE_DIRECTORY . '/' . $tempFilename;
            $storedTempPath = $disk->putFileAs(self::IMAGE_DIRECTORY, new File($imageTempPath), $tempFilename);
            if (!$storedTempPath) {
                $stream = @fopen($imageTempPath, 'rb');
                if ($stream) {
                    $storedTempPath = $disk->put($tempStoragePath, $stream) ? $tempStoragePath : null;
                    fclose($stream);
                }
            }
            if ($storedTempPath) {
                @unlink($imageTempPath);
            }

            if (!$storedTempPath) {
                Log::error('Artist video image temp upload failed', $context + [
                    'target' => $imagePath,
                    'temp' => $tempStoragePath,
                ]);
                return null;
            }

            $backupPath = null;
            if ($disk->exists($imagePath)) {
                $backupPath = $imagePath . '.bak_' . uniqid('', true);
                $disk->move($imagePath, $backupPath);
            }

            $moved = $disk->move($tempStoragePath, $imagePath);
            if (!$moved) {
                if ($disk->exists($tempStoragePath)) {
                    $disk->delete($tempStoragePath);
                }
                if ($backupPath && $disk->exists($backupPath)) {
                    $disk->move($backupPath, $imagePath);
                }
                Log::error('Artist video image replace failed', $context + [
                    'target' => $imagePath,
                ]);
                return null;
            }

            if ($backupPath && $disk->exists($backupPath)) {
                $disk->delete($backupPath);
            }

            return $imagePath;
        } catch (\Throwable $exception) {
            Log::error('Artist video image upload exception', $context + [
                'error' => $exception->getMessage(),
            ]);
            return null;
        }
    }
}
