<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;
use App\Services\GuestcamClientService;

class GuestcamServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->validateEnvironmentVariables();
      

        $this->app->singleton('guestcam.config', function ($app) {
            return [
                'base_url' => config('guestcam.base_url'),
                'api_token' => config('guestcam.api_token'),
            ];
        });

        // Register GuestcamClientService as a singleton
        $this->app->singleton(GuestcamClientService::class, function ($app) {
            return new GuestcamClientService();
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // No need to register anything explicitly here since it's already done in boot()
    }

    /**
     * Validate required environment variables for GuestcamClientService.
     *
     * @return void
     * @throws \Exception
     */
    private function validateEnvironmentVariables()
    {
        $requiredVars = [
            'VITE_GUESTCAM_SHARE_PAGE_URL',
            'VITE_GUESTCAM_CLIENT_NAME',
            'VITE_GUESTCAM_EVENT_NAME',
            'VITE_GUESTCAM_API_TOKEN', // 
        ];

        foreach ($requiredVars as $var) {
            if (empty(env($var))) {
                Log::error("Missing environment variable: {$var}");
                throw new \Exception("Required environment variable {$var} is missing.");
            }
        }
    }
}
