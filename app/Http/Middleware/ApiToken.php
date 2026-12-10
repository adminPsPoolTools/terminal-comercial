<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Acceso a la API externa (/api/v1/…) con token.
 * El token llega en la cabecera X-Api-Token, en "Authorization: Bearer …" o en ?token=.
 * Los tokens válidos están en .env: CRM_API_TOKENS=gesplanet:token1,otro:token2
 * (el nombre sirve para saber en los registros quién llama).
 */
class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) ($request->header('X-Api-Token') ?: $request->bearerToken() ?: $request->query('token', $request->input('token', '')));
        $clientes = (array) config('crm.api_externa.tokens', []);

        if (! $clientes) {
            return response()->json(['ok' => false, 'error' => 'La API externa no está configurada (CRM_API_TOKENS).'], 503, [], JSON_UNESCAPED_UNICODE);
        }

        foreach ($clientes as $nombre => $valido) {
            if ($token !== '' && hash_equals((string) $valido, $token)) {
                $request->attributes->set('api_cliente', $nombre);

                return $next($request);
            }
        }

        Log::warning('API externa: token no válido', ['ip' => $request->ip(), 'ruta' => $request->path()]);

        return response()->json(['ok' => false, 'error' => 'Token no válido.'], 401, [], JSON_UNESCAPED_UNICODE);
    }
}
