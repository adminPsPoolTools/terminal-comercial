<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

/**
 * Solicitudes de presupuesto. Mientras no tengan presupuesto hecho se pueden editar.
 * Los archivos adjuntos viven en la carpeta compartida de Gesplanet en
 * solicitudes_presupuestos/{codigo} (la misma que lee la API en obtenerSolicitudPresupuestoPorCodigo)
 * y se muestran por la ruta del terminal /archivos/solicitudes_presupuestos/{codigo}/{archivo}.
 */
class SolicitudesController extends Controller
{
    private const CARPETA = 'solicitudes_presupuestos';

    private const REGLAS_ARCHIVOS = [
        'archivos'   => ['nullable', 'array', 'max:10'],
        'archivos.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp,heic,heif,pdf,doc,docx,xls,xlsx,odt,ods,txt', 'max:10240'],
    ];

    private const MENSAJES = [
        'archivos.max'     => 'Como máximo 10 archivos a la vez.',
        'archivos.*.mimes' => 'Los archivos tienen que ser fotos (jpg, png…), PDF o documentos de Office.',
        'archivos.*.max'   => 'Cada archivo puede ocupar como máximo 10 MB.',
        'correo.email'     => 'El correo no es válido.',
        'required'         => 'Falta :attribute.',
        'fecha.date'       => 'La fecha no es válida.',
        'hora.date_format' => 'La hora tiene que ser hh:mm.',
    ];

    private const CAMPOS = [
        'cliente' => 'elegir el cliente', 'fecha' => 'la fecha', 'hora' => 'la hora', 'proyecto' => 'el proyecto',
        'caracter' => 'el carácter', 'categoria' => 'la categoría',
    ];

    public function __construct(protected ApiService $api) {}

    /** Resumen de solicitudes del comercial (los administradores pueden elegir otro o todos). */
    public function index()
    {
        $esAdmin = in_array((int) session('comercial_id'), config('crm.admin_comerciales', []));
        $usuarios = $esAdmin ? $this->api->obtenerUsuariosVendedores() : [];

        return view('solicitudes.index', compact('esAdmin', 'usuarios'));
    }

    /** Todas las del periodo: la pantalla filtra el resto de campos en el navegador, sin recargar. */
    public function list(Request $request)
    {
        $comercial = $this->usuarioConsultado($request->input('comercial'));
        [$filas, $fallo] = $this->api->buscarSolicitudesPresupuesto([
            'comercial'   => $comercial,      // 0 = todos (solo administradores, ver usuarioConsultado)
            'fecha_desde' => $this->fechaApi($request->input('fecha_desde'), date('Y') . '-01-01'),
            'fecha_hasta' => $this->fechaApi($request->input('fecha_hasta'), '2099-12-31'),
        ]);
        if ($fallo) {
            return view('partials.fallo-listado', ['que' => 'las solicitudes', 'fallo' => $fallo]);
        }

        foreach ($filas as $f) {
            $f->CLIENTE     = ClientesController::codigoCliente($f->CLIENTE ?? '');
            $f->PRESUPUESTO = self::presupuesto($f);
        }

        return view('solicitudes.list', ['solicitudes' => $filas, 'verComercial' => $comercial === 0]);
    }

    public function crear(Request $request)
    {
        $cliente = $request->input('cliente', '');

        return view('solicitudes.crear', array_merge(['cliente' => $cliente], $this->opciones($cliente)));
    }

    /** Correos conocidos del cliente elegido (JSON), para sugerirlos en el formulario. */
    public function correos(Request $request)
    {
        $cliente = ClientesController::codigoCliente($request->query('cliente', ''));
        abort_unless(ctype_digit($cliente), 404);

        return response()->json(collect($this->api->obtenerCorreosCliente($cliente))
            ->map(fn ($c) => trim((string) ($c->CORREO ?? '')))->filter()->unique()->values());
    }

    /**
     * Buscador de expedientes para asignarlo a la solicitud (JSON).
     * Por número abre ese expediente; por texto busca en la descripción (buscarExpedientes, desde 2000).
     */
    public function expedientes(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2 && ! ctype_digit($q)) {
            return response()->json(['expedientes' => [], 'total' => 0]);
        }

        $filas = [];
        if (ctype_digit($q) && ($e = $this->api->obtenerExpediente($q)) && ! empty($e->CODIGO)) {
            $filas[] = $e;
        }
        $filas = array_merge($filas, $this->api->buscarExpedientes([
            'cliente'       => '',
            'fecha_desde'   => '2000-01-01',
            'descripcion'   => mb_strtoupper($q),     // la API compara UPPER(descripcion) LIKE '%texto%'
            'comercial'     => (int) session('comercial_id'),
            'provincia'     => '',
            'poblacion'     => '',
            'estado'        => '0',
            'com_asig'      => '0',
            'cliente_presu' => '',
            'cliente_asign' => '',
        ]));

        $lista = collect($filas)
            ->map(fn ($e) => [
                'codigo'      => ClientesController::codigoCliente($e->CODIGO ?? ''),
                'descripcion' => trim((string) ($e->DESCRIPCION ?? '')),
                'fecha'       => ! empty($e->FECHA_ALTA) && strtotime($e->FECHA_ALTA) ? date('d/m/Y', strtotime($e->FECHA_ALTA)) : '',
                'estado'      => trim((string) ($e->ESTADO ?? '')),
            ])
            ->filter(fn ($e) => preg_match('/[1-9]/', $e['codigo']))
            ->unique('codigo')
            ->sortByDesc(fn ($e) => (int) $e['codigo'])
            ->values();

        return response()->json(['expedientes' => $lista->take(20)->all(), 'total' => $lista->count()]);
    }

    /** Código y descripción del expediente asignado a la solicitud (null si no tiene). */
    private function expedienteDe($codigo): ?array
    {
        $codigo = ClientesController::codigoCliente($codigo ?? '');
        if (! preg_match('/[1-9]/', $codigo)) {
            return null;
        }
        $e = $this->api->obtenerExpediente($codigo);

        return ['codigo' => $codigo, 'descripcion' => trim((string) ($e->DESCRIPCION ?? ''))];
    }

    public function store(Request $request)
    {
        $request->validate(['cliente' => ['required']] + $this->reglasCampos() + self::REGLAS_ARCHIVOS, self::MENSAJES, self::CAMPOS);

        $comercial = (int) session('comercial_id');
        $cliente   = $request->input('cliente', '');

        $codigoObj   = $this->api->obtenerSiguienteCodigoSolicitud();
        $nuevoCodigo = $codigoObj?->NUEVO_CODIGO ?? null;

        if (!$nuevoCodigo) {
            return back()->withInput()->with('error', 'No se pudo obtener un código para la solicitud.');
        }

        $datos = [
            'nuevo_codigo'   => $nuevoCodigo,
            'fecha'          => $this->fechaApi($request->input('fecha'), date('Y-m-d')),
            'hora'           => $request->input('hora', date('H:i')),
            'comercial'      => $comercial,
            'proyecto'       => $request->input('proyecto', '1'),
            'cliente'        => $cliente,
            'caracter'       => $request->input('caracter', '2'),
            'categoria'      => $request->input('categoria', ''),
            'correo'         => $request->input('correo', ''),
            'plantilla'      => $request->input('plantilla', ''),
            'expediente'     => self::numeroExpediente($request->input('expediente')),
            'visitaComercial' => null,
        ];

        $res = $this->api->crearSolicitudPresupuesto($datos);

        if ($res === null) {
            return back()->withInput()->with('error', 'Error al crear la solicitud.');
        }

        $mensaje = "Solicitud {$nuevoCodigo} creada correctamente.";
        [$subidos, $fallidos] = $this->subirArchivos($request, (string) $nuevoCodigo);
        if ($subidos) $mensaje .= " {$subidos} archivo(s) adjuntado(s).";

        // Si algún archivo falla, a la solicitud para volver a adjuntarlo
        if ($fallidos) {
            return redirect()->route('solicitudes.detalle', $nuevoCodigo)
                ->with('error', "{$mensaje} Pero no se pudo subir: " . implode(', ', $fallidos) . '. Vuelve a adjuntarlo.');
        }

        // Desde la pantalla Solicitudes se vuelve a ella; desde la ficha del cliente, a la ficha
        if ($request->input('origen') === 'solicitudes') {
            return redirect()->route('solicitudes.index')->with('success', $mensaje);
        }

        return $cliente
            ? redirect()->route('clientes.detalle', $cliente)->with('success', $mensaje)
            : redirect()->route('solicitudes.detalle', $nuevoCodigo)->with('success', $mensaje);
    }

    public function detalle(string $codigo)
    {
        $solicitud = $this->api->obtenerDetalleSolicitud($codigo);
        if ($solicitud && isset($solicitud->CLIENTE)) {
            $solicitud->CLIENTE = ClientesController::codigoCliente($solicitud->CLIENTE);   // viene como "11626.000000"
        }
        $editable  = $solicitud && ! $this->tienePresupuesto($solicitud);
        $expediente = $solicitud ? $this->expedienteDe($solicitud->EXPEDIENTE ?? null) : null;
        $archivos  = $solicitud
            ? $this->api->archivosDe(self::CARPETA . "/{$codigo}", (array) ($solicitud->imagenes ?? []))
            : [];

        // La API devuelve SELECT * FROM SOLICITUD_PRESUPUESTO: solo los códigos de
        // carácter (CARACTER) y categoría (CATEGORIA_SOLICITUD); se traducen a descripción.
        $opciones = $solicitud ? $this->opciones((string) ($solicitud->CLIENTE ?? '')) : [];
        if ($solicitud) {
            $buscar = function (array $lista, $cod) {
                foreach ($lista as $o) {
                    if ((string) ($o->CODIGO ?? '') === trim((string) $cod)) {
                        return $o->DESCRIPCIONCATEGORIA ?? $o->DESCRIPCION ?? null;
                    }
                }
                return null;
            };
            if (empty($solicitud->DESC_CARACTER) && isset($solicitud->CARACTER)) {
                $solicitud->DESC_CARACTER = $buscar($opciones['caracteres'], $solicitud->CARACTER);
            }
            if (empty($solicitud->DESCRIPCIONCATEGORIA) && isset($solicitud->CATEGORIA_SOLICITUD)) {
                $solicitud->DESCRIPCIONCATEGORIA = $buscar($opciones['categorias'], $solicitud->CATEGORIA_SOLICITUD);
            }
        }

        // Nombre del cliente para la cabecera (la solicitud solo trae su código)
        $clienteNombre = '';
        if ($solicitud && ! empty($solicitud->CLIENTE)) {
            $ficha = $this->api->obtenerCliente((string) $solicitud->CLIENTE);
            $clienteNombre = trim((string) ($ficha->DESCRIPCION ?? $ficha->descripcion ?? ''));
        }
        // «Volver»: a la ficha del cliente si se entró desde ella; si no, al resumen de solicitudes
        $desde = request('desde') === 'cliente' ? 'cliente' : '';

        return view('solicitudes.detalle', array_merge(
            compact('solicitud', 'codigo', 'editable', 'archivos', 'expediente', 'clienteNombre', 'desde'),
            $opciones
        ));
    }

    /**
     * Guarda los cambios (solo si aún no hay presupuesto) y sube los archivos adjuntos.
     * Con presupuesto hecho solo se pueden añadir archivos.
     */
    public function actualizar(Request $request, string $codigo)
    {
        $solicitud = $this->api->obtenerDetalleSolicitud($codigo);
        abort_if(! $solicitud, 404, 'Solicitud no encontrada.');

        $editable = ! $this->tienePresupuesto($solicitud);
        $request->validate(($editable ? $this->reglasCampos() : []) + self::REGLAS_ARCHIVOS, self::MENSAJES, self::CAMPOS);

        $mensajes = [];

        if ($editable) {
            $ok = $this->api->actualizarSolicitudPresupuesto([
                'codigo'          => $codigo,
                'fecha'           => $this->fechaApi($request->input('fecha'), $solicitud->FECHA ?? date('Y-m-d')),
                'hora'            => $request->input('hora'),
                'proyecto'        => $request->input('proyecto'),
                'caracter'        => $request->input('caracter'),
                'categoria'       => $request->input('categoria'),
                'correo'          => (string) $request->input('correo', ''),
                'texto_plantilla' => (string) $request->input('plantilla', ''),
                'expediente'      => self::numeroExpediente($request->input('expediente', $solicitud->EXPEDIENTE ?? '')),
                // No se toca desde aquí, pero el UPDATE la sobrescribe: se manda como está
                'visitaComercial' => ($solicitud->VISITACOMERCIAL ?? '') !== '' ? $solicitud->VISITACOMERCIAL : null,
            ]);
            if (! $ok) {
                return back()->withInput()->with('error', 'No se pudo guardar la solicitud. Inténtalo de nuevo.');
            }
            $mensajes[] = 'Solicitud guardada.';
        } elseif ($request->hasAny(['fecha', 'hora', 'proyecto', 'caracter', 'categoria', 'plantilla'])) {
            $mensajes[] = 'La solicitud ya tiene presupuesto: no se han cambiado sus datos.';
        }

        [$subidos, $fallidos] = $this->subirArchivos($request, $codigo);
        if ($subidos) $mensajes[] = "{$subidos} archivo(s) adjuntado(s).";

        $redirect = redirect()->route('solicitudes.detalle', array_filter(['codigo' => $codigo, 'desde' => $request->input('desde') === 'cliente' ? 'cliente' : null]));
        if ($fallidos) {
            return $redirect->with('error', trim(implode(' ', $mensajes) . ' No se pudo subir: ' . implode(', ', $fallidos) . '. Vuelve a adjuntarlo.'));
        }

        return $redirect->with('success', implode(' ', $mensajes) ?: 'Sin cambios.');
    }

    /** Número de expediente para la API: solo dígitos, "0" si no hay. */
    private static function numeroExpediente($valor): string
    {
        $c = ClientesController::codigoCliente($valor ?? '');

        return ctype_digit($c) && preg_match('/[1-9]/', $c) ? ltrim($c, '0') : '0';
    }

    /** Una solicitud con presupuesto hecho ya no se edita. */
    private function tienePresupuesto(object $solicitud): bool
    {
        return self::presupuesto($solicitud) !== null;
    }

    /** Número de presupuesto de una solicitud; null si está pendiente (campo vacío, 0 o sin ningún número). */
    public static function presupuesto(object $solicitud): ?string
    {
        $p = ClientesController::codigoCliente($solicitud->PRESUPUESTO ?? '');

        return preg_match('/[1-9]/', $p) ? $p : null;
    }

    private function reglasCampos(): array
    {
        return [
            'fecha'     => ['required', 'date'],
            'hora'      => ['required', 'date_format:H:i'],
            'proyecto'  => ['required'],
            'caracter'  => ['required'],
            'categoria' => ['required'],
            'correo'    => ['nullable', 'email'],
            'plantilla' => ['nullable', 'string'],
        ];
    }

    private function opciones(string $cliente): array
    {
        return [
            'proyectos'  => $this->api->obtenerProyectosSolicitud(),
            'caracteres' => $this->api->obtenerCaracteresSolicitud(),
            'categorias' => $this->api->obtenerCategoriasSolicitud(),
            'correos'    => $cliente !== '' ? $this->api->obtenerCorreosCliente($cliente) : [],
        ];
    }

    /** Sube los archivos del campo archivos[] a solicitudes_presupuestos/{codigo}. Devuelve [subidos, nombres fallidos]. */
    private function subirArchivos(Request $request, string $codigo): array
    {
        $subidos = 0;
        $fallidos = [];
        $sello = date('Ymd-His');

        foreach ((array) $request->file('archivos', []) as $i => $f) {
            if (! $f || ! $f->isValid()) {
                continue;
            }
            $ext = strtolower($f->getClientOriginalExtension() ?: ($f->guessExtension() ?: 'bin'));
            $ext = $ext === 'jpeg' ? 'jpg' : $ext;
            // La API pasa el nombre por Str::slug(): solo letras, números y guiones
            $nombre = "solicitud-{$sello}-" . ($i + 1) . ".{$ext}";

            if ($this->api->subirArchivo(self::CARPETA . "/{$codigo}", $f->getRealPath(), $nombre, $f->getMimeType() ?: 'application/octet-stream')) {
                $subidos++;
            } else {
                $fallidos[] = $f->getClientOriginalName();
            }
        }

        return [$subidos, $fallidos];
    }
}
