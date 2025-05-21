<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Manager\FirebaseService;

class FirebaseProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // No bootstrap actions required for FirebaseService
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FirebaseService::class, function () {
            return new FirebaseService();
        });
    }
}
