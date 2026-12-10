<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/';

    public function boot(): void
    {
        // API externa: 60 peticiones/minuto por token (o por IP si no trae token)
        RateLimiter::for('api', function (Request $request) {
            $clave = $request->header('X-Api-Token') ?: $request->bearerToken() ?: $request->query('token') ?: $request->ip();

            return Limit::perMinute((int) config('crm.api_externa.por_minuto', 60))->by(sha1((string) $clave));
        });

        // Páginas públicas de seguimiento: por IP, para que no se puedan recorrer albaranes
        RateLimiter::for('seguimiento', fn (Request $request) => Limit::perMinute((int) config('crm.dachser.por_minuto', 20))->by($request->ip()));

        $this->routes(function () {
            // API para programas externos (Gesplanet…): /api/v1/…, con token (routes/api.php)
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
