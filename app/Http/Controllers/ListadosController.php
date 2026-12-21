<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ListadosController extends Controller
{
    /**
     * Listados de la API (ListadosController de ApiGesplanet_TC). Todos reciben
     * fecha_desde, fecha_hasta y comercial.
     * Columnas: [campo, etiqueta, tipo] con tipo text|money|int|date|cliente
     * ("cliente" enlaza a la ficha usando el valor del campo como código).
     */
    public const LISTADOS = [
        'ventas-clientes' => [
            'titulo'   => 'Ventas clientes por provincias',
            'endpoint' => 'obtenerVentasClientesProvincias',
            'vista'    => 'listados.clientes-provincia',   // agrupado: por clientes o solo totales
            'columnas' => [
                ['PROVINCIA', 'Provincia', 'text'],
                ['CODIGO', 'Código', 'cliente'],
                ['DESCRIPCION', 'Cliente', 'text'],
                ['TIMPORTEBASE', 'Base imponible', 'money'],
            ],
        ],
        'ventas-secciones' => [
            'titulo'   => 'Ventas artículos por secciones',
            // obtenerVentasSeccionesDetalle añade grupo, familia y unidades (docs/api-listados.md);
            // mientras la API no la tenga se usa obtenerVentasSecciones (solo por sección)
            'endpoint'    => 'obtenerVentasSeccionesDetalle',
            'alternativo' => 'obtenerVentasSecciones',
            'vista'       => 'listados.secciones',
            'cache'       => 300,   // cambiar de agrupación (sección, grupo, familia) no vuelve a consultar
            'columnas' => [
                ['DESCRIPCION_SECCION', 'Sección', 'text'],
                ['ARTICULO', 'Artículo', 'text'],
                ['DESCRIPCION_ARTICULO', 'Descripción', 'text'],
                ['TIMPORTEBASE', 'Base imponible', 'money'],
            ],
        ],
        'clientes-nuevos' => [
            'titulo'   => 'Clientes nuevos',
            'endpoint' => 'obtenerNuevosClientes',
            'columnas' => [
                ['CODIGO', 'Código', 'cliente'],
                ['DESCRIPCION', 'Cliente', 'text'],
                ['FECHA_ALTA', 'Fecha alta', 'date'],
                ['POBLACION', 'Población', 'text'],
                ['PROVINCIA', 'Provincia', 'text'],
                ['TELEFONOFIJO', 'Teléfono', 'text'],
            ],
        ],
        'ventas-provincias' => [
            'titulo'   => 'Ventas por provincias',
            'endpoint' => 'obtenerVentasProvincias',
            'columnas' => [
                ['PROVINCIA', 'Provincia', 'text'],
                ['VENTAS', 'Ventas', 'money'],
                ['CLIENTES_TOTAL', 'Clientes', 'int'],
                ['CLIENTES_NUEVOS', 'Clientes nuevos', 'int'],
                ['VISITAS_COMERCIALES', 'Visitas', 'int'],
                ['PRESUPUESTOS_REALIZADOS', 'Presup. realizados', 'int'],
                ['PRESUPUESTOS_APROBADOS', 'Presup. aprobados', 'int'],
            ],
        ],
        'ranking-ventas' => [
            'titulo'   => 'Ranking ventas (top 10)',
            'endpoint' => 'obtenerRankingVentas',
            'columnas' => [
                ['CLIENTE', 'Código', 'cliente'],
                ['DESCRIPCION', 'Cliente', 'text'],
                ['PROVINCIA', 'Provincia', 'text'],
                ['DISTANCIA', 'Distancia', 'int'],
                ['VISITAS', 'Visitas', 'int'],
                ['VENTAS', 'Ventas', 'money'],
            ],
        ],
        'ranking-visitas' => [
            'titulo'   => 'Ranking visitas comerciales (top 10)',
            'endpoint' => 'obtenerRankingVisitas',
            'columnas' => [
                ['CLIENTE', 'Código', 'cliente'],
                ['DESCRIPCION', 'Cliente', 'text'],
                ['PROVINCIA', 'Provincia', 'text'],
                ['DISTANCIA', 'Distancia', 'int'],
                ['VISITAS', 'Visitas', 'int'],
                ['VENTAS', 'Ventas', 'money'],
            ],
        ],
        'control-visitas' => [
            'titulo'   => 'Control de visitas',
            'endpoint' => 'obtenerControlVisitasExtendido',
            'columnas' => [
                ['CLIENTE', 'Código', 'cliente'],
                ['DESCRIPCION', 'Cliente', 'text'],
                ['PROVINCIA', 'Provincia', 'text'],
                ['EXPEDIENTE', 'Expediente', 'text'],
                ['VISITAS', 'Visitas', 'int'],
                ['VENTAS', 'Ventas', 'money'],
            ],
        ],
        // Procedimiento RELLENA_TPMLSTMESES_COMPARATIVA: una fila por año con ventas (VTA), beneficio (BFO),
        // unidades (CAN) y litros de cada mes. tipo = 0, como la web antigua (listado_ventas_comparativa_anual.php)
        'comparativa-anual' => [
            'titulo'   => 'Comparativa anual de ventas por meses',
            'endpoint' => 'obtenerVentasComparativaAnual',
            'filtros'  => ['tipo' => 0],
            'vista'    => 'listados.comparativa',
            'columnas' => [],
        ],
        'ventas-provincias-anual' => [
            'titulo'   => 'Ventas anuales por provincia (3 años)',
            'endpoint' => 'obtenerVentasProvinciaAnual',
            'columnas' => [
                ['PROVINCIA', 'Provincia', 'text'],
                ['ANO_ACTUAL', 'Año actual', 'money'],
                ['ANO_ANTERIOR1', 'Año anterior', 'money'],
                ['ANO_ANTERIOR2', 'Hace 2 años', 'money'],
            ],
        ],
        'ventas-clientes-anual' => [
            'titulo'   => 'Ventas anuales por cliente (3 años)',
            'endpoint' => 'obtenerVentasClientesAnual',
            'filtros'  => ['descripcion' => ''],
            'columnas' => [
                ['CLIENTE', 'Cliente', 'text'],
                ['ANO_ACTUAL', 'Año actual', 'money'],
                ['ANO_ANTERIOR1', 'Año anterior', 'money'],
                ['ANO_ANTERIOR2', 'Hace 2 años', 'money'],
            ],
        ],
        // Filtros propios (artículo, provincia, población, sección o grupo): ver filtrosArticulos()
        'ventas-articulos' => [
            'titulo'   => 'Ventas por cliente y artículo',
            'endpoint' => 'obtenerListadoVentasClientesArticulos',
            'paginar'  => 25,
            'columnas' => [
                ['CLIENTE', 'Código', 'cliente'],
                ['DES_CLIENTE', 'Cliente', 'text'],
                ['ARTICULO', 'Artículo', 'text'],
                ['DES_ARTICULO', 'Descripción', 'text'],
                ['TOTAL_CANTIDAD', 'Unidades', 'int'],
                ['TIMPORTEBASE', 'Base imponible', 'money'],
            ],
        ],
        'facturas-clientes' => [
            'oculto'   => true,   // fuera del menú de momento (se puede volver a mostrar quitando esta línea)
            'titulo'   => 'Facturas clientes',
            'endpoint' => 'obtenerFacturasClientes',
            'columnas' => [
                ['SERIE', 'Serie', 'text'],
                ['NUMERO_FACTURA', 'Factura', 'text'],
                ['FECHA', 'Fecha', 'date'],
                ['CLIENTE', 'Código', 'cliente'],
                ['DES_CLIENTE', 'Cliente', 'text'],
                ['IMPORTE', 'Importe', 'money'],
            ],
        ],
    ];

    public function __construct(protected ApiService $api) {}

    public function index()
    {
        $comercial = session('comercial_id');
        $listados  = self::LISTADOS;
        $provincias = $this->api->provinciasRecordadas();
        $secciones  = $this->api->obtenerSecciones();

        return view('listados.index', compact('comercial', 'listados', 'provincias', 'secciones'));
    }

    public function ver(Request $request, string $tipo)
    {
        $def = self::LISTADOS[$tipo] ?? abort(404);
        [$desde, $hasta] = $this->rango($request);

        $filtros = [
            'fecha_desde' => $desde,
            'fecha_hasta' => $hasta,
            'comercial'   => (int) session('comercial_id'),
        ] + ($def['filtros'] ?? []);
        if ($tipo === 'ventas-articulos') {
            $filtros += $this->filtrosArticulos($request);
        }

        [$res, $endpoint] = $this->pedir($def, $filtros);
        $filas   = $this->filas($tipo, $res);

        if (isset($def['vista'])) {
            return view($def['vista'], [
                'filas'    => $filas,
                'error'    => $res === null,
                'detalle'  => $endpoint === $def['endpoint'],   // false: la API aún no tiene la versión con grupo y familia
                'agrupar'  => in_array($request->input('agrupar'), ['seccion', 'grupo', 'familia'], true) ? $request->input('agrupar') : 'seccion',
            ]);
        }
        $resumen = [];

        if ($tipo === 'control-visitas') {
            // Resumen: nº de clientes según cuántas visitas han recibido
            $control = $this->api->listado('obtenerControlVisitas', $filtros);
            if (is_object($control)) {
                $resumen['Clientes visitados'] = $control->CLIENTES_VISITADOS ?? 0;
                foreach ((array) ($control->VISITAS ?? []) as $v) {
                    $n = (int) ($v->CANTIDAD_VISITAS_COMERCIALES ?? 0);
                    $resumen['Clientes con ' . $n . ' ' . ($n === 1 ? 'visita' : 'visitas')] = $v->CLIENTES ?? 0;
                }
            }
        }

        return view('listados.tabla', [
            'columnas' => $def['columnas'],
            'filas'    => $filas,
            'resumen'  => $resumen,
            'paginar'  => $def['paginar'] ?? 0,
            'error'    => $res === null,
        ]);
    }

    /** Llama al endpoint del listado (o al alternativo si el primero falla). Devuelve [respuesta, endpoint usado]. */
    private function pedir(array $def, array $filtros): array
    {
        foreach (array_filter([$def['endpoint'], $def['alternativo'] ?? null]) as $endpoint) {
            $clave = 'listado:' . md5($endpoint . json_encode($filtros));
            $res = isset($def['cache']) ? Cache::get($clave) : null;
            $res ??= $this->api->listado($endpoint, $filtros);
            if ($res !== null) {
                if (isset($def['cache'])) {
                    Cache::put($clave, $res, $def['cache']);
                }
                return [$res, $endpoint];
            }
        }

        return [null, null];
    }

    /** Grupos de una sección (opciones del filtro «Grupo» de Ventas por cliente y artículo). */
    public function grupos(Request $request)
    {
        $seccion = trim((string) $request->query('seccion', ''));

        return response()->json($seccion === '' ? [] : collect($this->api->obtenerGruposSeccion($seccion))
            ->map(fn ($g) => ['codigo' => trim((string) ($g->CODIGO ?? '')), 'nombre' => trim((string) ($g->DESCRIPCION ?? $g->CODIGO ?? ''))])
            ->values());
    }

    /**
     * Filtros de obtenerListadoVentasClientesArticulos. La API usa «Todas» para no filtrar y
     * s_g_f = 1 sección, 2 grupo (3 familia, sin lista en la API) con su código en codigo_s_g_f.
     */
    private function filtrosArticulos(Request $request): array
    {
        $seccion = trim((string) $request->input('seccion', ''));
        $grupo   = trim((string) $request->input('grupo', ''));
        [$sgf, $codigo] = match (true) {
            $grupo !== ''   => [2, $grupo],
            $seccion !== '' => [1, $seccion],
            default          => ['Todas', 'Todas'],
        };

        return [
            'descripcion_articulo' => trim((string) $request->input('articulo', '')),
            'provincia'            => $request->input('provincia') ?: 'Todas',
            'poblacion'            => $request->input('poblacion') ?: 'Todas',
            's_g_f'                => $sgf,
            'codigo_s_g_f'         => $codigo,
            'tipo_orden'           => 1,     // por cliente y artículo
            'orden_asc_desc'       => 1,
        ];
    }

    public function clientes(Request $request)
    {
        $comercial = session('comercial_id');
        $filtros   = [
            'comercial'            => $comercial,
            'nombre_cliente'       => $request->input('nombre_cliente', ''),
            'categoria_cliente'    => $request->input('categoria_cliente', ''),
            'provincia'            => $request->input('provincia', ''),
            'poblacion'            => $request->input('poblacion', ''),
            // Clientes con ventas desde la fecha indicada (obtenerListadoClientes)
            'fecha_desde_clientes' => $this->fechaApi($request->input('fecha_desde')),
            'fecha_alta'           => '',
            'fecha_visitado'       => '',
        ];
        $clientes  = $this->api->listadoClientes($filtros);
        return view('listados.clientes', compact('clientes', 'comercial'));
    }

    /**
     * Rango de fechas en formato API. "anual" = año completo de la fecha desde;
     * "mensual" = fechas indicadas (por defecto, mes actual).
     */
    private function rango(Request $request): array
    {
        $desde = $this->fechaApi($request->input('fecha_desde'), date('01/m/Y'));
        $hasta = $this->fechaApi($request->input('fecha_hasta'), date('t/m/Y'));

        if ($request->input('tipo') === 'anual') {
            $anio  = (int) substr($desde, 0, 4) ?: (int) date('Y');
            $desde = $this->fechaApi("01/01/{$anio}");
            $hasta = $this->fechaApi("31/12/{$anio}");
        }

        return [$desde, $hasta];
    }

    /** Convierte la respuesta de la API en una lista de filas (objetos). */
    private function filas(string $tipo, mixed $res): array
    {
        if ($tipo === 'ventas-provincias') {
            // La API devuelve [filasProvincias, {PROVINCIA: {CLIENTES_NUEVOS, ...}}]
            if (! is_array($res) || count($res) < 2) {
                return [];
            }
            [$provincias, $detalle] = $res;
            $detalle = (array) $detalle;

            return array_map(function ($p) use ($detalle) {
                return (object) array_merge((array) $p, (array) ($detalle[$p->PROVINCIA ?? ''] ?? []));
            }, (array) $provincias);
        }

        return is_array($res) ? array_values(array_filter($res, 'is_object')) : [];
    }
}
