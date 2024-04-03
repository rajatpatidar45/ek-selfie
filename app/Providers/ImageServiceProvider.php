<?php

namespace App\Providers;

use App\Services\ImageUploadService;
use App\Services\ImageUploadServiceImpl;
use Illuminate\Support\ServiceProvider;

class ImageServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //
        $this->app->singleton(ImageUploadService::class, ImageUploadServiceImpl::class);
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
