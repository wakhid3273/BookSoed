<?php

namespace App\Providers;

use App\Contracts\CheckshotClient;
use App\Http\Middleware\EnsureUserIsActive;
use App\Services\MockCheckshotClient;
use Illuminate\Routing\Router;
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
    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', EnsureUserIsActive::class);
    }
}
