<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SeguimientoAlbaranService;
use Illuminate\Http\Request;

/**
 * API externa: seguimiento de un albarán.
 *   GET /api/v1/albaranes/{codigo}/seguimiento[?formato=json|texto|url|ir][&transportista=dachser]
 * Ver docs/api-externa.md.
 */
class SeguimientoController extends Controller
{
    public function __construct(protected SeguimientoAlbaranService $servicio) {}

    public function albaran(Request $request, string $codigo)
    {
        $codigo = preg_replace('/\.0+$/', '', trim($codigo));
        $formato = strtolower((string) $request->query('formato', 'json'));
        $datos = $this->servicio->datos($codigo, $request->query('transportista'));

        if (! $datos['ok']) {
            return $formato === 'texto'
                ? response('ERROR|' . $datos['error'], $datos['http'])->header('Content-Type', 'text/plain; charset=utf-8')
                : response()->json(['ok' => false, 'error' => $datos['error']], $datos['http'], [], JSON_UNESCAPED_UNICODE);
        }

        switch ($formato) {
            case 'url':
                return response((string) $datos['url_seguimiento'], $datos['url_seguimiento'] ? 200 : 404)
                    ->header('Content-Type', 'text/plain; charset=utf-8');

            case 'ir':
                return $datos['url_seguimiento']
                    ? redirect()->away($datos['url_seguimiento'])
                    : response($datos['mensaje'] ?? 'Sin seguimiento para este albarán.', 404)->header('Content-Type', 'text/plain; charset=utf-8');

            case 'texto':
                // ESTADO|FECHA|EXPEDICION|URL|AGENCIA  (fácil de partir desde Gesplanet/Delphi)
                $estado = $datos['estado']['texto'] ?? ($datos['encontrado'] === false ? 'NO ENCONTRADO' : ($datos['url_seguimiento'] ? 'VER ENLACE' : 'SIN SEGUIMIENTO'));

                return response(implode('|', [$estado, $datos['estado']['fecha'] ?? '', $datos['expedicion'] ?? '', $datos['url_seguimiento'] ?? '', $datos['agencia'] ?? '']))
                    ->header('Content-Type', 'text/plain; charset=utf-8');

            default:
                return response()->json($datos, 200, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}
