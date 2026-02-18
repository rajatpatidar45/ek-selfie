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
        $base_url = config('guestcamclient.web_url') . '/api/' . config('guestcamclient.client_name') . '/' . config('guestcamclient.event_name');
        $api_token = config('guestcamclient.api_token');
        $this->app->singleton(GuestcamClientService::class, function ($app) use($base_url, $api_token) {
            $client = new GuzzleClient([
                'base_uri' => $base_url,
                'headers' => [
                    'api-token' => $api_token,
                    'Content-Type' => 'application/json',
                    // 'Origin' => $_SERVER['SERVER_ADDR'],
                    'Origin' => config('services.app_env') == 'production'? $_SERVER['SERVER_ADDR'] : '',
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
        $requiredConfigVars = [
            'guestcamclient.web_url',
            'guestcamclient.client_name',
            'guestcamclient.event_name',
            'guestcamclient.api_token',
        ];
        foreach ($requiredConfigVars as $configVar) {
            $configValue = config($configVar);
            if (empty($configValue)) {
                Log::error("Missing configuration value: {$configVar}");
                throw new \Exception("Required configuration value {$configVar} is missing.");
            }
        }
    }
}
