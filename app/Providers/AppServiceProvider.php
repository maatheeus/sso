<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fix for MySQL 5.6 max key length (767 bytes)
        Schema::defaultStringLength(191);

        // Register custom legacy user provider
        \Illuminate\Support\Facades\Auth::provider('legacy', function ($app, array $config) {
            $model = $config['model'];
            $salt = $config['salt'] ?? '';
            return new \App\Auth\LegacyUserProvider($model, $salt);
        });
    }
}
