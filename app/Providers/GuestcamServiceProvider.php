<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;
use App\Services\GuestcamClientService;
use GuzzleHttp\Client as GuzzleClient;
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
        $base_url = env('VITE_GUESTCAM_SHARE_PAGE_URL') . '/api/' . env('VITE_GUESTCAM_CLIENT_NAME') . '/' . env('VITE_GUESTCAM_EVENT_NAME');
        $api_token = env('VITE_GUESTCAM_API_TOKEN');
        $this->app->singleton(GuestcamClientService::class, function ($app) use($base_url,$api_token) {
            $client = new GuzzleClient([
                'base_uri' => $base_url,
                'headers' => [
                    'api-token' => $api_token,
                    'Content-Type' => 'application/json'
                ],
                'timeout' => 30,
            ]);
            return new GuestcamClientService($base_url,$client);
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