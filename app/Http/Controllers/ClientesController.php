<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
        $this->validarCliente($request);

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

        // La API crea un cliente nuevo cada vez que recibe codigo = 0: si el mismo formulario
        // llega dos veces (doble clic, recargar tras enviar, conexión lenta…) solo se crea uno.
        $alta  = preg_replace('/[^a-zA-Z0-9-]/', '', (string) $request->input('_alta', ''));
        $clave = $alta !== '' ? "alta-cliente:{$comercial}:{$alta}" : null;

        if ($clave && !Cache::add($clave, 'en-curso', now()->addHour())) {
            $previo = Cache::get($clave);
            if ($previo && $previo !== 'en-curso') {
                return redirect()->route('clientes.detalle', $previo)
                    ->with('success', 'Este cliente ya se había creado (el formulario se envió dos veces).');
            }
            return redirect()->route('clientes.index')
                ->with('error', 'El alta de este cliente ya se está guardando. Espera unos segundos y búscalo en el listado antes de volver a crearlo.');
        }

        // No se puede dar de alta un CIF que ya tiene otro cliente (de cualquier comercial)
        if (trim((string) $request->input('cif')) !== '') {
            $repetidos = $this->api->clientesConCif($request->input('cif'));
            $aviso = $repetidos === null
                ? 'No se ha podido comprobar si el CIF ya existe (sin conexión con la API). Inténtalo de nuevo en unos minutos.'
                : ($repetidos ? self::avisoCifRepetido($repetidos) : null);

            if ($aviso) {
                if ($clave) {
                    Cache::forget($clave);
                }
                return back()->withInput()->withErrors(['cif' => $aviso]);
            }
        }

        $resultado = $this->api->crearCliente($datos);

        if ($resultado && !empty($resultado->codigo)) {
            $nuevo  = self::codigoCliente($resultado->codigo);
            if ($clave) {
                Cache::put($clave, $nuevo, now()->addHour());
            }
            $fallos = $this->guardarTemporadas($nuevo, $request);
            if ($fallos) {
                return redirect()->route('clientes.editar', $nuevo)->withFragment('temporadas')
                    ->with('error', 'Cliente creado, pero no se han podido guardar los horarios: ' . implode(' ', $fallos) . ' Revísalos aquí.');
            }

            return redirect()->route('clientes.detalle', $nuevo)
                ->with('success', 'Cliente creado correctamente.');
        }

        if ($clave) {
            Cache::forget($clave);   // no se ha creado: se puede volver a intentar con el mismo formulario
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
        ) + ['temporadas' => $this->temporadas($codigo)]);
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
        $this->validarCliente($request);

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
            $fallos = $this->guardarTemporadas($codigo, $request);
            if ($fallos) {
                return redirect()->route('clientes.editar', $codigo)->withFragment('temporadas')
                    ->with('error', 'Cliente guardado, pero hay horarios que no se han podido guardar: ' . implode(' ', $fallos));
            }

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
        return view('clientes.tabs.horarios', ['temporadas' => $this->temporadas($codigo), 'codigo' => $codigo]);
    }

    /**
     * Temporadas del cliente con sus horas, en el formato del editor de horarios:
     * [{linea, descripcion, desde, hasta (aaaa-mm-dd), horas: [{desde, hasta (hh:mm), original}]}].
     */
    private function temporadas(string $codigo): array
    {
        $dia  = fn ($v) => $this->fechaApi(substr(trim((string) $v), 0, 10)) ?: trim((string) $v);
        $hora = fn ($v) => substr(trim((string) $v), 0, 5);

        return collect($this->api->obtenerHorariosCliente($codigo))
            ->filter(fn ($t) => isset($t->LINEA) && $t->LINEA !== '')
            ->map(function ($t) use ($codigo, $dia, $hora) {
                $linea = self::codigoCliente($t->LINEA);
                $horas = collect($this->api->obtenerHorasTemporada($codigo, $linea))
                    ->map(fn ($h) => ['desde' => $hora($h->DESDE_HORA ?? ''), 'hasta' => $hora($h->HASTA_HORA ?? ''), 'original' => (string) ($h->DESDE_HORA ?? '')])
                    ->sortBy('desde')->values()->all();

                return [
                    'linea'       => $linea,
                    'descripcion' => trim((string) ($t->DESCRIPCION ?? '')),
                    'desde'       => $dia($t->DESDE_DIA ?? ''),
                    'hasta'       => $dia($t->HASTA_DIA ?? ''),
                    'horas'       => $horas,
                ];
            })
            ->sortBy('desde')->values()->all();
    }

    /**
     * Guarda las temporadas que llegan del formulario (campo «temporadas», JSON del editor) comparándolas
     * con las que hay: borra las quitadas, crea las nuevas y cambia solo lo que ha cambiado.
     * Devuelve los fallos (vacío si todo ha ido bien o si el formulario no trae el campo).
     */
    private function guardarTemporadas(string $codigo, Request $request): array
    {
        if (! $request->has('temporadas')) {
            return [];
        }
        $nuevas = json_decode((string) $request->input('temporadas'), true);
        if (! is_array($nuevas)) {
            return ['Los horarios no han llegado bien.'];
        }

        $fallos = [];
        $hora   = fn ($v) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', substr(trim((string) $v), 0, 5)) ? substr(trim((string) $v), 0, 5) : null;
        $actuales = collect($this->temporadas($codigo))->keyBy('linea');
        $quedan   = [];

        foreach ($nuevas as $t) {
            $desc  = trim((string) ($t['descripcion'] ?? ''));
            $desde = $this->fechaApi($t['desde'] ?? '');
            $hasta = $this->fechaApi($t['hasta'] ?? '');
            if ($desc === '' || $desde === '' || $hasta === '') {
                $fallos[] = 'Temporada «' . ($desc ?: 'sin nombre') . '»: faltan el nombre o las fechas.';
                continue;
            }
            $horas = collect($t['horas'] ?? [])
                ->map(fn ($h) => ['desde' => $hora($h['desde'] ?? ''), 'hasta' => $hora($h['hasta'] ?? '')])
                ->filter(fn ($h) => $h['desde'] && $h['hasta'] && $h['desde'] < $h['hasta'])
                ->unique('desde')->values();

            $linea  = self::codigoCliente($t['linea'] ?? '');
            $antes  = $linea !== '' ? $actuales->get($linea) : null;
            if ($antes) {
                $quedan[] = $linea;
                if ([$antes['descripcion'], $antes['desde'], $antes['hasta']] !== [$desc, $desde, $hasta]
                    && $this->api->guardarTemporada($codigo, $linea, $desc, $desde, $hasta) === null) {
                    $fallos[] = "No se ha podido modificar la temporada «{$desc}». {$this->api->falloHorario}";
                    continue;
                }
            } else {
                $linea = $this->api->guardarTemporada($codigo, '', $desc, $desde, $hasta);
                if ($linea === null) {
                    $fallos[] = "No se ha podido crear la temporada «{$desc}». {$this->api->falloHorario}";
                    continue;
                }
                $antes = ['horas' => []];
            }

            // Horas: se borran las que ya no están (o cambian) y se graban las nuevas
            $clave = fn ($h) => $h['desde'] . '-' . $h['hasta'];
            $ya    = collect($antes['horas'])->keyBy($clave);
            $piden = $horas->keyBy($clave);
            $siguen = [];   // horas de inicio que no se han podido quitar: no se puede grabar otra igual
            foreach ($ya->diffKeys($piden) as $h) {
                if (! $this->api->borrarHoraTemporada($codigo, $linea, $h['original'])) {
                    $fallos[] = "No se ha podido quitar el horario {$h['desde']}–{$h['hasta']} de «{$desc}». {$this->api->falloHorario}";
                    $siguen[] = $h['desde'];
                }
            }
            foreach ($piden->diffKeys($ya) as $h) {
                if (in_array($h['desde'], $siguen, true)) {
                    continue;
                }
                if (! $this->api->grabarHoraTemporada($codigo, $linea, $h['desde'], $h['hasta'])) {
                    $fallos[] = "No se ha podido grabar el horario {$h['desde']}–{$h['hasta']} de «{$desc}». {$this->api->falloHorario}";
                }
            }
        }

        // Temporadas quitadas en pantalla (solo las que se mostraron: si la carga falló, no se borra nada).
        // Primero sus horas, después la temporada.
        $mostradas = array_filter(explode(',', (string) $request->input('temporadas_cargadas', '')), 'strlen');
        foreach ($actuales->only($mostradas)->except($quedan) as $linea => $t) {
            $linea = (string) $linea;
            foreach ($t['horas'] as $h) {
                $this->api->borrarHoraTemporada($codigo, $linea, $h['original']);
            }
            if (! $this->api->borrarTemporada($codigo, $linea)) {
                $fallos[] = "No se ha podido borrar la temporada «{$t['descripcion']}». {$this->api->falloHorario}";
            }
        }

        return $fallos;
    }

    /** Aviso en el formulario de alta mientras se escribe el CIF: ¿ya lo tiene otro cliente? */
    public function comprobarCif(Request $request)
    {
        $repetidos = $this->api->clientesConCif((string) $request->query('cif', ''));

        return response()->json([
            'comprobado' => $repetidos !== null,
            'aviso'      => $repetidos ? self::avisoCifRepetido($repetidos) : null,
        ]);
    }

    /**
     * Datos obligatorios del cliente, al crearlo y al editarlo (el formulario los marca con *): nombre,
     * categoría, dirección, CP, población, provincia, país, teléfono fijo, email y al menos un horario.
     */
    private function validarCliente(Request $request): void
    {
        // Temporadas: lo que no venga se rellena como en el formulario («Temporada N», desde
        // hoy hasta dentro de 10 años). El comercial solo tiene que poner las horas.
        $temporadas = json_decode((string) $request->input('temporadas', '[]'), true);
        if (is_array($temporadas)) {
            foreach (array_values($temporadas) as $n => $t) {
                if (! is_array($t)) {
                    continue;
                }
                $t['descripcion'] = trim((string) ($t['descripcion'] ?? '')) ?: 'Temporada ' . ($n + 1);
                $t['desde'] = ($t['desde'] ?? '') ?: now()->format('Y-m-d');
                $t['hasta'] = ($t['hasta'] ?? '') ?: now()->addYears(10)->format('Y-m-d');
                $temporadas[$n] = $t;
            }
            $request->merge(['temporadas' => json_encode(array_values($temporadas), JSON_UNESCAPED_UNICODE)]);
        }

        // Datos obligatorios (el formulario los marca con *; aquí se comprueban igualmente)
        $request->validate([
            'descripcion'  => ['required', 'string', 'max:100'],
            'categoria'    => ['required'],
            'direccion'    => ['required', 'string', 'max:100'],
            'cp'           => ['required', 'string', 'max:10'],
            'poblacion'    => ['required', 'string', 'max:60'],
            'provincia'    => ['required', 'string'],
            'pais'         => ['required', 'string', 'max:60'],
            'telefonofijo' => ['required', 'string', 'max:20'],
            'correo'       => ['required', 'email', 'max:100'],
            'temporadas'   => ['required', function ($campo, $valor, $falla) {
                if (! self::hayTemporadaCompleta((string) $valor)) {
                    $falla('Falta el horario del cliente: pon al menos una franja de horas (por ejemplo, de 09:00 a 14:00).');
                }
            }],
        ], [
            'temporadas.required' => 'Falta el horario del cliente: pon al menos una franja de horas (por ejemplo, de 09:00 a 14:00).',
            'required' => 'Falta :attribute.',
            'email'    => 'El email no es válido.',
            'max'      => ':attribute es demasiado largo (máximo :max caracteres).',
        ], [
            'descripcion'  => 'el nombre',
            'categoria'    => 'la categoría',
            'direccion'    => 'la dirección',
            'cp'           => 'el código postal',
            'poblacion'    => 'la población',
            'provincia'    => 'la provincia',
            'pais'         => 'el país',
            'telefonofijo' => 'el teléfono fijo',
            'correo'       => 'el email',
        ]);
    }

    /** ¿El JSON de temporadas del formulario trae al menos una con nombre, fechas y una franja de horas válida? */
    private static function hayTemporadaCompleta(string $json): bool
    {
        $hora = fn ($v) => preg_match('/^([01]\d|2[0-3]):[0-5]\d/', trim((string) $v)) ? substr(trim((string) $v), 0, 5) : null;

        foreach ((array) json_decode($json, true) as $t) {
            if (! is_array($t) || trim((string) ($t['descripcion'] ?? '')) === '' || empty($t['desde']) || empty($t['hasta'])) {
                continue;
            }
            foreach ((array) ($t['horas'] ?? []) as $h) {
                $de = $hora($h['desde'] ?? '');
                $a  = $hora($h['hasta'] ?? '');
                if ($de && $a && $de < $a) {
                    return true;
                }
            }
        }

        return false;
    }

    protected static function avisoCifRepetido(array $repetidos): string
    {
        $lista = implode(', ', array_map(fn ($c) => "{$c['codigo']} – {$c['nombre']}", array_slice($repetidos, 0, 3)));

        return 'Ya existe un cliente con este CIF (' . $lista . '). No se puede dar de alta otra vez: búscalo en el listado de clientes.';
    }

    /** Código de cliente sin espacios ni decimales a cero ("11626.000000" → "11626"). */
    public static function codigoCliente($codigo): string
    {
        return preg_replace('/[.,]0+$/', '', trim((string) $codigo));
    }
}
