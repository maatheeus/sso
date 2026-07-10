<?php

declare(strict_types = 1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
        Schema::defaultStringLength(191);

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        RedirectResponse::macro('success', function (string $message): RedirectResponse {
            return $this->with('success', $message);
        });

        // Resolve qualquer ability contra as permissões do banco. Retorna true
        // para conceder; null (nunca false) para o fluxo seguir às Policies.
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasPermission($ability) ?: null;
        });

        // Register custom legacy user provider
        \Illuminate\Support\Facades\Auth::provider('legacy', function ($app, array $config) {
            $model = $config['model'];
            $salt  = $config['salt'] ?? '';

            return new \App\Auth\LegacyUserProvider($model, $salt);
        });
    }
}
