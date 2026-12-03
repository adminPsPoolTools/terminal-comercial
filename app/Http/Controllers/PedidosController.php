<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class PedidosController extends Controller
{
    public function __construct(protected ApiService $api) {}

    public function index()
    {
        $comercial = session('comercial_id');
        $estados   = $this->api->obtenerEstadosPedido();

        return view('pedidos.index', compact('comercial', 'estados'));
    }

    public function detalle(string $codigo)
    {
        $cabecera = $this->api->obtenerDetallePedido($codigo);
        $lineas   = $this->api->obtenerLineasPedido($codigo);

        // Albaranes del pedido, con su envío y enlace de seguimiento (máx. 10 para no eternizar la carga)
        $albaranes = [];
        foreach (array_slice($this->api->obtenerAlbaranesDePedido($codigo), 0, 10) as $tiquet) {
            $alb = $this->api->obtenerDetalleAlbaran($tiquet);
            $albaranes[] = (object) [
                'codigo'      => $tiquet,
                'fecha'       => $alb->FECHA ?? null,
                'importe'     => $alb->IMPORTECONIVA ?? $alb->BASEIMPONIBLE ?? null,
                'seguimiento' => \App\Support\Seguimiento::de($alb, fn () => $this->api->cpEntregaAlbaran($alb), $tiquet),
            ];
        }

        return view('pedidos.detalle', compact('cabecera', 'lineas', 'codigo', 'albaranes'));
    }

    public function list(Request $request)
    {
        $comercial = session('comercial_id');

        $filtros = [
            'cliente'         => $request->input('cliente', ''),
            'fecha_desde'     => $this->fechaApi($request->input('fecha_desde'), date('01/01/Y')),
            'titulo'          => $request->input('titulo', ''),
            'estado'          => $request->input('estado', ''),
            'comercial'       => $comercial,
            'estado_servido'  => $request->input('estado_servido', ''),
        ];

        $pedidos     = $this->api->buscarPedidos($filtros);
        $hideCliente = !empty($filtros['cliente']);
        return view('pedidos.list', compact('pedidos', 'comercial', 'hideCliente'));
    }
}
