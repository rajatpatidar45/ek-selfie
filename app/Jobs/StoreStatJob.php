<?php

namespace App\Jobs;

use App\Services\StatService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class StoreStatJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;

    public function __construct(private array $payload)
    {
    }

    public function handle(StatService $statService): void
    {
        $result = $statService->store($this->payload);

        if (($result['status'] ?? false) === false) {
            Log::warning('Stats job validation failed.', [
                'errors' => $result['errors'] ?? null,
                'payload' => $this->payload,
            ]);
        }
    }
}
