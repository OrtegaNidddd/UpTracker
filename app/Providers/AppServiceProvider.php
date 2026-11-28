<?php

namespace App\Providers;

use App\Events\IncidentLogged;
use App\Listeners\DispatchIncidentNotifications;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Event::listen(IncidentLogged::class, DispatchIncidentNotifications::class);

        // Gate para control de acceso de Super Administrador
        Gate::define('super-admin', fn (User $user) => $user->isSuperAdmin());

        // Rate limiter para endpoints de autenticación API (prevención de ataques de fuerza bruta)
        RateLimiter::for('api.auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Rate limiter para endpoints protegidos de la API
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Registrar scheduler para que se inicie automáticamente con `php artisan dev` o `composer run dev`
        if ($this->app->runningInConsole() && class_exists(DevCommands::class)) {
            DevCommands::artisan('schedule:work', 'scheduler');
        }
    }
}
