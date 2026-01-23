<?php

namespace App\Jobs;

use App\Services\MediaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RegenerateMediaFromPlayersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $players;
    public array $options;

    public $tries = 1;

    public function __construct(array $players, array $options = [])
    {
        $this->players = $players;
        $this->options = $options;
    }

    public function handle(MediaService $mediaService): void
    {
        Log::info('Media regeneration job started', [
            'players' => $this->players,
            'options' => $this->options,
        ]);
        $result = $mediaService->createOrGetMediaFromPlayers($this->players, $this->options);

        if (($result['status_code'] ?? 500) !== 200) {
            Log::warning('Media regeneration failed', [
                'status_code' => $result['status_code'] ?? null,
                'payload' => $result['payload'] ?? null,
            ]);
            return;
        }

        Log::info('Media regeneration job finished', [
            'payload' => $result['payload'] ?? null,
        ]);
    }
}
