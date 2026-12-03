<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use App\Services\DachserService;
use App\Support\Seguimiento;

class AlbaranesController extends Controller
{
    public function __construct(protected ApiService $api) {}

    public function detalle(string $codigo)
    {
        $cabecera = $this->api->obtenerDetalleAlbaran($codigo);
        $lineas   = $this->api->obtenerLineasAlbaran($codigo);
        $seguimiento = Seguimiento::de($cabecera, fn () => $this->api->cpEntregaAlbaran($cabecera), $codigo);

        return view('albaranes.detalle', compact('cabecera', 'lineas', 'codigo', 'seguimiento'));
    }

    /** Seguimiento de Dachser (Azkar) del albarán, consultando su API con el nº de albarán. */
    public function seguimiento(string $codigo, DachserService $dachser)
    {
        $cabecera = $this->api->obtenerDetalleAlbaran($codigo);
        $agencia = trim((string) ($cabecera->DESCRIPCION_AGENCIA ?? ''));

        // Si la API de Gesplanet responde y el albarán no es de Dachser, a la ficha del albarán
        if ($cabecera && ! Seguimiento::esDachser($cabecera, $agencia)) {
            return redirect()->route('albaranes.detalle', $codigo);
        }

        $envio = $dachser->historial($codigo);

        return view('albaranes.seguimiento', compact('codigo', 'cabecera', 'envio'));
    }
}
