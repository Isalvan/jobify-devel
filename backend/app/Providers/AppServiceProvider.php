<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('email')) . '|' . $request->ip()));

        \Illuminate\Support\Facades\Gate::policy(\App\Models\Aplicacion::class, \App\Policies\AplicacionPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Valoracion::class, \App\Policies\ValoracionPolicy::class);
    }
}
