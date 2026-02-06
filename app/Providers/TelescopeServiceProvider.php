<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Register any application services.
     */
    // public function register(): void
    // {
    //     Telescope::night();

    //     $this->hideSensitiveRequestDetails();

    //     $isLocal = $this->app->environment('local');

    //     Telescope::filter(function (IncomingEntry $entry) use ($isLocal) {
    //         return $isLocal ||
    //             $entry->isReportableException() ||
    //             $entry->isFailedRequest() ||
    //             $entry->isFailedJob() ||
    //             $entry->isScheduledTask() ||
    //             $entry->hasMonitoredTag();
    //     });

    //     // ✅ Force Telescope to check authorization even in local (optional)
    //     Telescope::auth(function ($request) {
    //         return config('telescope.always_authenticate')
    //             ? Gate::allows('viewTelescope', [$request->user()])
    //             : true;
    //     });
    // }

    /**
     * Prevent sensitive request details from being logged by Telescope.
     */
    // protected function hideSensitiveRequestDetails(): void
    // {
    //     if ($this->app->environment('local')) {
    //         return;
    //     }

    //     Telescope::hideRequestParameters(['_token']);
    //     Telescope::hideRequestHeaders(['cookie', 'x-csrf-token', 'x-xsrf-token']);
    // }

    /**
     * Register the Telescope gate.
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', function ($user = null) {
            $user = $user ?? auth('web')->user();

            // Log for debug
            Log::info('Telescope access check', [
                'env' => app()->environment(),
                'user_email' => $user?->email,
                'role' => $user?->role ?? 'null',
            ]);

            // Allow all in local, restrict in production
            if (!app()->environment('production')) {
                return true;
            }

            // Only admins in production
            return $user && $user->role === 'user';
        });
    }
}
