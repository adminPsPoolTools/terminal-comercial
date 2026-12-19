<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class ClientesController extends Controller
{
    public function __construct(protected ApiService $api) {}

    public function index()
    {
        $comercial  = session('comercial_id');
        $categorias = $this->api->obtenerCategorias();
        $tipos      = $this->api->obtenerTipos();
        $provincias = $this->api->obtenerProvincias();

        return view('clientes.index', compact('comercial', 'categorias', 'tipos', 'provincias'));
    }

    public function detalle(string $codigo)
    {
        // Algunas consultas de la API devuelven el código como número con decimales
        // ("11626.000000"): se redirige a la URL limpia (/clientes/11626).
        $limpio = self::codigoCliente($codigo);
        if ($limpio !== $codigo && $limpio !== '') {
            return redirect()->route('clientes.detalle', $limpio, 301);
        }

        $comercial = session('comercial_id');
        $cliente   = $this->api->obtenerCliente($codigo);

        return view('clientes.detalle', compact('comercial', 'cliente', 'codigo'));
    }

    public function list(Request $request)
    {
        $comercial = session('comercial_id');

        $filtros = [
            'nombre_cliente'       => $request->input('busqueda', ''),
            'categoria_cliente'    => $request->input('categoria', ''),
            'provincia'            => $request->input('provincia', ''),
            'poblacion'            => $request->input('poblacion', ''),
            'comercial'            => $comercial,
            'fecha_desde_clientes' => '',
            'fecha_alta'           => '',
            'fecha_visitado'       => '',
        ];

        $clientes = $this->api->buscarClientes($filtros);
        return view('clientes.list', compact('clientes', 'comercial'));
    }

    /** Buscador de cliente de «Nueva solicitud» y «Nueva visita» (JSON): por nombre, código o teléfono, entre los del comercial. */
    public function buscarJson(Request $request)
    {
        $normal = fn ($s) => mb_strtolower(\Illuminate\Support\Str::ascii((string) $s));
        $palabras = preg_split('/\s+/', $normal($request->query('q')), -1, PREG_SPLIT_NO_EMPTY);
        $todos = collect($this->api->clientesDelComercial((int) session('comercial_id')))
            ->filter(fn ($c) => ! is_null($c->CODIGO ?? null));
        if ($todos->isEmpty()) {
            return response()->json(['ok' => false], 502);
        }

        $hay = $palabras ? $todos->filter(function ($c) use ($normal, $palabras) {
            $texto = $normal(implode(' ', [$c->CODIGO, $c->DESCRIPCION ?? '', $c->TELEFONOFIJO ?? '', $c->TELEFONOMOVIL ?? '']));
            foreach ($palabras as $p) {
                if (! str_contains($texto, $p)) return false;
            }
            return true;
        }) : collect();

        return response()->json([
            'ok'       => true,
            'total'    => $hay->count(),
            'clientes' => $hay->take(20)->map(fn ($c) => [
                'codigo' => self::codigoCliente($c->CODIGO),
                'nombre' => trim((string) ($c->DESCRIPCION ?? '')),
            ])->values(),
        ]);
    }

    public function crear()
    {
        $categorias = $this->api->obtenerCategorias();
        $tipos      = $this->api->obtenerTipos();
        $provincias = $this->api->obtenerProvincias();

        return view('clientes.crear', compact('categorias', 'tipos', 'provincias'));
    }

    public function store(Request $request)
    {
        $comercial = (int) session('comercial_id');

        $esExt = $request->input('es_extracomunitario', 'N');
        $impuesto = match($esExt) {
            'I', 'E' => '99',
            'N'      => '21',
            default  => '0',
        };

        $datos = [
            'comercial'                       => $comercial,
            'codigo'                          => 0,
            'cif'                             => $request->input('cif', ''),
            'categoria'                       => $request->input('categoria', ''),
            'tipocliente'                     => $request->input('tipocliente', ''),
            'descripcion'                     => $request->input('descripcion', ''),
            'alias'                           => $request->input('alias', ''),
            'direccion'                       => $request->input('direccion', ''),
            'apcorreos'                       => $request->input('apcorreos', ''),
            'cp'                              => $request->input('cp', ''),
            'poblacion'                       => $request->input('poblacion', ''),
            'comarca'                         => $request->input('comarca', ''),
            'provincia'                       => $request->input('provincia', ''),
            'pais'                            => $request->input('pais', ''),
            'telefonofijo'                    => $request->input('telefonofijo', ''),
            'telefonomovil'                   => $request->input('telefonomovil', ''),
            'fax'                             => $request->input('fax', ''),
            'correo'                          => $request->input('correo', ''),
            'web'                             => $request->input('web', ''),
            'contacto'                        => $request->input('contacto', ''),
            'comentario_comercial_cliente'    => $request->input('comentario_comercial_cliente', ''),
            'comentario_alerta_comercial'     => $request->input('comentario_alerta_comercial', ''),
            'libre10_cliente'                 => $request->input('libre10_cliente', ''),
            'direccionenviomercancia'         => $request->input('direccionenviomercancia', ''),
            'cpenviomercancia'                => $request->input('cpenviomercancia', ''),
            'poblacionenviomercancia'         => $request->input('poblacionenviomercancia', ''),
            'provinciaenviomercancia'         => $request->input('provinciaenviomercancia', ''),
            'telefonofijoenviomercancia'      => $request->input('telefonofijoenviomercancia', ''),
            'telefonomovilenviomercancia'     => $request->input('telefonomovilenviomercancia', ''),
            'faxenviomercancia'               => $request->input('faxenviomercancia', ''),
            'correoenviomercancia'            => $request->input('correoenviomercancia', ''),
            'vendedor'                        => $comercial,
            'vendedor_asignado'               => $comercial,
            'usuario_alta'                    => $comercial,
            'usuario_ultima_modificacion'     => $comercial,
            'es_extracomunitario'             => $esExt,
            'impuesto'                        => $impuesto,
            'temas_interes'                   => '',
        ];

        $resultado = $this->api->crearCliente($datos);

        if ($resultado && !empty($resultado->codigo)) {
            return redirect()->route('clientes.detalle', $resultado->codigo)
                ->with('success', 'Cliente creado correctamente.');
        }

        return back()->withInput()->with('error', 'Error al crear el cliente. Comprueba los datos e inténtalo de nuevo.');
    }

    public function editar(string $codigo)
    {
        $comercial  = (int) session('comercial_id');
        $cliente    = $this->api->obtenerCliente($codigo);
        $categorias = $this->api->obtenerCategorias();
        $tipos      = $this->api->obtenerTipos();
        $provincias = $this->api->obtenerProvincias();
        $contactos  = $this->api->obtenerContactosCliente($codigo, $comercial);

        // El detalle de cliente solo trae la descripción de categoría/tipo, no el código;
        // lo recuperamos buscando la descripción correspondiente en los listados.
        $categoriaCodigo = $this->buscarCodigoPorDescripcion($categorias, 'DESCRIPCIONCATEGORIA', $cliente->DESCRIPCIONCATEGORIA ?? '');
        $tipoCodigo      = $this->buscarCodigoPorDescripcion($tipos, 'DESCRIPCION', $cliente->DESCRIPCIONTIPO ?? '');

        $contactoDefecto = null;
        foreach ($contactos as $contacto) {
            if (($contacto->CONTACTO_POR_DEFECTO ?? '') === 'S') {
                $contactoDefecto = $contacto;
                break;
            }
        }
        $contactoNombre = $contactoDefecto->NOMBRE ?? ($contactos[0]->NOMBRE ?? '');

        return view('clientes.editar', compact(
            'cliente', 'codigo', 'categorias', 'tipos', 'provincias',
            'categoriaCodigo', 'tipoCodigo', 'contactoNombre'
        ));
    }

    protected function buscarCodigoPorDescripcion(array $lista, string $campoDescripcion, string $descripcion): string
    {
        if ($descripcion === '') {
            return '';
        }

        foreach ($lista as $item) {
            if (mb_strtolower(trim($item->{$campoDescripcion} ?? '')) === mb_strtolower(trim($descripcion))) {
                return (string) $item->CODIGO;
            }
        }

        return '';
    }

    public function update(string $codigo, Request $request)
    {
        $comercial = (int) session('comercial_id');

        $esExt = $request->input('es_extracomunitario', 'N');
        $impuesto = match($esExt) {
            'I', 'E' => '99',
            'N'      => '21',
            default  => '0',
        };

        $datos = [
            'comercial'                       => $comercial,
            'codigo'                          => $codigo,
            'cif'                             => $request->input('cif', ''),
            'categoria'                       => $request->input('categoria', ''),
            'tipocliente'                     => $request->input('tipocliente', ''),
            'descripcion'                     => $request->input('descripcion', ''),
            'alias'                           => $request->input('alias', ''),
            'direccion'                       => $request->input('direccion', ''),
            'apcorreos'                       => $request->input('apcorreos', ''),
            'cp'                              => $request->input('cp', ''),
            'poblacion'                       => $request->input('poblacion', ''),
            'comarca'                         => $request->input('comarca', ''),
            'provincia'                       => $request->input('provincia', ''),
            'pais'                            => $request->input('pais', ''),
            'telefonofijo'                    => $request->input('telefonofijo', ''),
            'telefonomovil'                   => $request->input('telefonomovil', ''),
            'fax'                             => $request->input('fax', ''),
            'correo'                          => $request->input('correo', ''),
            'web'                             => $request->input('web', ''),
            'contacto'                        => $request->input('contacto', ''),
            'comentario_comercial_cliente'    => $request->input('comentario_comercial_cliente', ''),
            'comentario_alerta_comercial'     => $request->input('comentario_alerta_comercial', ''),
            'libre10_cliente'                 => $request->input('libre10_cliente', ''),
            'direccionenviomercancia'         => $request->input('direccionenviomercancia', ''),
            'cpenviomercancia'                => $request->input('cpenviomercancia', ''),
            'poblacionenviomercancia'         => $request->input('poblacionenviomercancia', ''),
            'provinciaenviomercancia'         => $request->input('provinciaenviomercancia', ''),
            'telefonofijoenviomercancia'      => $request->input('telefonofijoenviomercancia', ''),
            'telefonomovilenviomercancia'     => $request->input('telefonomovilenviomercancia', ''),
            'faxenviomercancia'               => $request->input('faxenviomercancia', ''),
            'correoenviomercancia'            => $request->input('correoenviomercancia', ''),
            'vendedor'                        => $comercial,
            'vendedor_asignado'               => $comercial,
            'usuario_alta'                    => $comercial,
            'usuario_ultima_modificacion'     => $comercial,
            'es_extracomunitario'             => $esExt,
            'impuesto'                        => $impuesto,
            'temas_interes'                   => '',
        ];

        $resultado = $this->api->crearCliente($datos);

        if ($resultado) {
            return redirect()->route('clientes.detalle', $codigo)
                ->with('success', 'Cliente actualizado correctamente.');
        }

        return back()->withInput()->with('error', 'Error al actualizar el cliente. Comprueba los datos e inténtalo de nuevo.');
    }

    public function tabContactos(string $codigo)
    {
        $comercial  = (int) session('comercial_id');
        $contactos  = $this->api->obtenerContactosCliente($codigo, $comercial);
        return view('clientes.tabs.contactos', compact('contactos'));
    }

    public function tabDirecciones(string $codigo)
    {
        $direcciones = $this->api->obtenerDireccionesCliente($codigo);
        return view('clientes.tabs.direcciones', compact('direcciones'));
    }

    public function tabVisitas(string $codigo)
    {
        $comercial = (int) session('comercial_id');
        $visitas   = $this->api->obtenerVisitasCliente($codigo, $comercial);
        return view('clientes.tabs.visitas', compact('visitas', 'codigo'));
    }

    public function tabIncidencias(string $codigo)
    {
        $incidencias = $this->api->obtenerIncidenciasCliente($codigo);
        return view('clientes.tabs.incidencias', compact('incidencias'));
    }

    public function tabSolicitudes(string $codigo)
    {
        // Todas: la pestaña filtra pendientes / realizadas en el navegador
        $solicitudes = $this->api->obtenerSolicitudesPresupuestoCliente($codigo);
        foreach ($solicitudes as $s) {
            $s->PRESUPUESTO = SolicitudesController::presupuesto($s);
        }

        return view('clientes.tabs.solicitudes', compact('solicitudes', 'codigo'));
    }

    public function tabVentasSgfa(string $codigo, Request $request)
    {
        $fechaDesde = $this->fechaApi($request->input('fecha_desde'), date('Y-01-01'));
        $ventas     = $this->api->obtenerVentasSgfa($fechaDesde, $codigo);
        return view('clientes.tabs.ventas_sgfa', compact('ventas', 'fechaDesde'));
    }

    public function tabArticulosVendidos(string $codigo, Request $request)
    {
        $fechaDesde = $this->fechaApi($request->input('fecha_desde'), date('Y-01-01'));
        $articulos  = $this->api->obtenerArticulosVendidos($fechaDesde, $codigo);
        return view('clientes.tabs.articulos_vendidos', compact('articulos', 'fechaDesde'));
    }

    public function tabLlamadas(string $codigo)
    {
        $llamadas = $this->api->obtenerLlamadasCliente($codigo);
        return view('clientes.tabs.llamadas', compact('llamadas'));
    }

    public function tabAlbaranes(string $codigo, Request $request)
    {
        $comercial  = (int) session('comercial_id');
        $fechaDesde = $this->fechaApi($request->input('fecha_desde'), date('Y-01-01'));
        $albaranes  = $this->api->obtenerAlbaranesCliente($fechaDesde, $comercial, $codigo);
        return view('clientes.tabs.albaranes', compact('albaranes', 'fechaDesde'));
    }

    public function tabHorarios(string $codigo)
    {
        $horarios = $this->api->obtenerHorariosCliente($codigo);
        return view('clientes.tabs.horarios', compact('horarios'));
    }

    /** Código de cliente sin espacios ni decimales a cero ("11626.000000" → "11626"). */
    public static function codigoCliente($codigo): string
    {
        return preg_replace('/[.,]0+$/', '', trim((string) $codigo));
    }
}
