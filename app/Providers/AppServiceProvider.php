<?php

namespace App\Providers;

use App\Contracts\CheckshotClient;
use App\Services\MockCheckshotClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CheckshotClient::class, MockCheckshotClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
