<?php

namespace App\Providers;

use App\Services\BookingService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Mail;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BookingService::class, function ($app) {
            return new BookingService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {}
}
