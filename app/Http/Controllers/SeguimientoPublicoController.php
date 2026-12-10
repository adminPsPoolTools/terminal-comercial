<?php

namespace App\Http\Controllers;

use App\Services\SeguimientoAlbaranService;
use Illuminate\Http\Request;

/**
 * Seguimiento público de Dachser para el cliente, sin iniciar sesión.
 *
 *  - /dachser/{albaran}: solo con el albarán. Genera expires (ahora + 30 días) y la firma,
 *    y redirige al enlace firmado. Es la URL para pasarle a alguien un albarán.
 *  - /seguimiento/{albaran}?expires=…&firma=…: la página. Solo con firma buena y vigente.
 *  - /api_dachser.php?codigo=…[&expires=…&firma=…]: formato de la web antigua (compatibilidad).
 *
 * La firma es HMAC-SHA256("albaran|expires") con crm.dachser.clave_firma (como la web antigua).
 * Con Dachser solo se habla por su API, con el albarán y la X-Api-Key (DachserService).
 */
class SeguimientoPublicoController extends Controller
{
    public function ver(Request $request, string $albaran, SeguimientoAlbaranService $servicio)
    {
        $error = SeguimientoAlbaranService::errorFirma($albaran, $request->query('expires'), $request->query('firma'));
        if ($error) {
            return $this->pagina($albaran, null, $error, 403);
        }

        $datos = $servicio->datos($albaran, 'dachser');
        $error = ! $datos['ok'] ? $datos['error'] : (! $datos['encontrado'] ? $datos['mensaje'] : null);

        return $this->pagina($albaran, $datos, $error);
    }

    /** Solo el albarán: se firma aquí dentro y se manda al enlace firmado. */
    public function abrir(string $albaran, SeguimientoAlbaranService $servicio)
    {
        $albaran = ClientesController::codigoCliente($albaran);   // 2609897.000000 → 2609897

        return redirect()->to($servicio->urlPublica($albaran));
    }

    /** Enlaces de la web antigua: api_dachser.php?codigo=…&expires=…&firma=… (o solo ?codigo=…). */
    public function antiguo(Request $request, SeguimientoAlbaranService $servicio)
    {
        $albaran = ClientesController::codigoCliente((string) $request->query('codigo', ''));
        if (! preg_match('/^[0-9]+$/', $albaran)) {
            return $this->pagina($albaran, null, 'Falta el número de albarán.', 404);
        }

        if (! $request->filled('firma')) {
            return $this->abrir($albaran, $servicio);
        }

        return redirect()->route('seguimiento.publico', [
            'albaran' => $albaran,
            'expires' => $request->query('expires'),
            'firma'   => $request->query('firma'),
        ]);
    }

    private function pagina(string $albaran, ?array $datos, ?string $error, int $estado = 200)
    {
        return response()
            ->view('seguimiento.publico', compact('albaran', 'datos', 'error'), $estado)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
