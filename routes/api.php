<?php

use App\Http\Controllers\Api\SeguimientoController;
use Illuminate\Support\Facades\Route;

/*
| API externa del terminal, para programas de fuera (Gesplanet…).
| Prefijo /api (RouteServiceProvider), token obligatorio (middleware api.token,
| tokens en .env → CRM_API_TOKENS) y 60 peticiones/minuto por token.
| Documentación: docs/api-externa.md
*/

Route::prefix('v1')->middleware('api.token')->group(function () {
    Route::get('/albaranes/{codigo}/seguimiento', [SeguimientoController::class, 'albaran'])
        ->where('codigo', '[0-9]+(\.0+)?')
        ->name('api.albaranes.seguimiento');
});

// Cualquier otra ruta /api/… responde en JSON
Route::fallback(fn () => response()->json(['ok' => false, 'error' => 'Ruta de la API no encontrada.'], 404, [], JSON_UNESCAPED_UNICODE));
