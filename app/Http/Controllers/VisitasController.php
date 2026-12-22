<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class VisitasController extends Controller
{
    public function __construct(protected ApiService $api) {}

    /** Tipos de visita (VISITASCOMERCIALES.TIPO). */
    public const TIPOS = ['0' => 'Telefónica', '1' => 'Directa', '2' => 'Correo'];

    /** Listado de visitas del comercial (los administradores pueden elegir otro o todos). */
    public function index()
    {
        $esAdmin = in_array((int) session('comercial_id'), config('crm.admin_comerciales', []));
        $usuarios = $esAdmin ? $this->api->obtenerUsuariosVendedores() : [];

        return view('visitas.index', compact('esAdmin', 'usuarios'));
    }

    /** Todas las del periodo: la pantalla filtra el resto de campos en el navegador, sin recargar. */
    public function list(Request $request)
    {
        $comercial = $this->usuarioConsultado($request->input('comercial'));
        [$filas, $fallo] = $this->api->buscarVisitasComerciales([
            'comercial'   => $comercial,      // 0 = todos (solo administradores, ver usuarioConsultado)
            'fecha_desde' => $this->fechaApi($request->input('fecha_desde'), date('Y-m-01')),
            'fecha_hasta' => $this->fechaApi($request->input('fecha_hasta'), '2099-12-31'),
        ]);
        if ($fallo) {
            return view('partials.fallo-listado', ['que' => 'las visitas', 'fallo' => $fallo]);
        }

        $motivos = collect($this->api->motivosVisitasGuardados())
            ->mapWithKeys(fn ($m) => [trim((string) ($m->CODIGO ?? '')) => trim((string) ($m->DESCRIPCION_MOTIVO ?? ''))]);
        foreach ($filas as $f) {
            $f->CLIENTE = ClientesController::codigoCliente($f->CLIENTE ?? '');
            $tipo = ClientesController::codigoCliente($f->TIPO ?? '');
            $f->tipo = self::TIPOS[$tipo] ?? ($tipo !== '' ? $tipo : '');
            $motivo = ClientesController::codigoCliente($f->MOTIVO ?? '');
            $f->motivo = $motivos[$motivo] ?? ($motivo !== '' && $motivo !== '0' ? $motivo : '');
        }

        return view('visitas.list', ['visitas' => $filas, 'verComercial' => $comercial === 0]);
    }

    /** Contactos y delegaciones del cliente elegido en «Nueva visita» (JSON). */
    public function datosCliente(Request $request)
    {
        $cliente = ClientesController::codigoCliente($request->query('cliente', ''));
        abort_unless(ctype_digit($cliente), 404);
        $opcion = fn ($valor, $texto) => ['valor' => trim((string) $valor), 'texto' => trim((string) $texto) ?: '—'];

        return response()->json([
            'contactos' => collect($this->api->obtenerContactosCliente($cliente, (int) session('comercial_id')))
                ->map(fn ($c) => $opcion($c->CODIGO ?? $c->CONTACTO ?? '', $c->NOMBRE ?? $c->CONTACTO ?? ''))
                ->filter(fn ($o) => $o['valor'] !== '')->values(),
            'direcciones' => collect($this->api->obtenerDireccionesCliente($cliente))
                ->map(fn ($d) => $opcion($d->LINEA ?? $d->CODIGO ?? '', $d->DESCRIPCION ?? $d->DIRECCION ?? ''))
                ->filter(fn ($o) => $o['valor'] !== '')->values(),
        ]);
    }

    public function crear(Request $request)
    {
        $cliente    = $request->input('cliente', '');
        $comercial  = (int) session('comercial_id');
        $motivos    = $this->api->obtenerMotivosVisitas();
        $acciones   = $this->api->obtenerListaAccionesVisitas();
        $asuntos    = $this->api->obtenerListaAsuntosVisitas();
        $contactos  = $cliente ? $this->api->obtenerContactosCliente($cliente, $comercial) : [];
        $direcciones = $cliente ? $this->api->obtenerDireccionesCliente($cliente) : [];

        return view('visitas.crear', compact('cliente', 'comercial', 'motivos', 'acciones', 'asuntos', 'contactos', 'direcciones'));
    }

    public function store(Request $request)
    {
        $request->validate(['cliente' => ['required']], ['cliente.required' => 'Falta elegir el cliente.']);
        $comercial = (int) session('comercial_id');
        $cliente   = $request->input('cliente', '');

        // Obtener código nuevo antes de crear
        $codigoObj = $this->api->obtenerNuevoCodigoVisita();
        $codigo    = $codigoObj?->ULTIMOCODIGO ?? null;

        if (!$codigo) {
            return back()->withInput()->with('error', 'No se pudo obtener un código para la visita.');
        }

        // Campos opcionales: enviar 0 si vacíos (SQL Server no acepta null en esas columnas)
        $datos = [
            'vendedor'          => $comercial,
            'cliente'           => $cliente,
            'proyecto'          => $request->input('proyecto', '1'),
            'fecha'             => $request->input('fecha', date('Y-m-d')),
            'hora'              => $request->input('hora', date('H:i')),
            'tipo'              => $request->input('tipo', '0'),
            'motivo'            => $request->input('motivo') ?: '0',
            'comentario_motivo' => $request->input('comentario_motivo', ''),
            'contacto'          => $request->input('contacto') ?: '0',
            'lineaDireccion'    => $request->input('lineaDireccion') ?: '0',
            'comentario'        => $request->input('comentario', ''),
            'codigo'            => $codigo,
        ];

        $res = $this->api->crearVisitaComercial($datos);

        if ($res !== null) {
            // Asignar acciones y asuntos en llamadas separadas
            $acciones = array_filter((array) $request->input('acciones', []), fn ($v) => $v !== '' && $v !== null);
            $asuntos  = array_filter((array) $request->input('asuntos', []), fn ($v) => $v !== '' && $v !== null);
            if ($acciones) $this->api->asignarAccionesVisita((string) $codigo, $acciones);
            if ($asuntos)  $this->api->asignarAsuntosVisita((string) $codigo, $asuntos);

            // Desde la pantalla Visitas se vuelve a ella; desde la ficha del cliente, a la ficha
            if ($request->input('origen') === 'visitas') {
                return redirect()->route('visitas.index')->with('success', "Visita {$codigo} creada correctamente.");
            }

            return $cliente
                ? redirect()->route('clientes.detalle', $cliente)->with('success', 'Visita creada correctamente.')
                : redirect()->route('visitas.detalle', $codigo)->with('success', 'Visita creada correctamente.');
        }

        return back()->withInput()->with('error', 'Error al crear la visita.');
    }

    public function detalle(Request $request, string $codigo)
    {
        $visita   = $this->api->obtenerDetalleVisita($codigo);
        abort_if(! $visita || ! isset($visita->CODIGO), 404, 'Visita no encontrada.');
        $acciones = $this->api->obtenerAccionesVisita($codigo);
        $asuntos  = $this->api->obtenerAsuntosVisita($codigo);

        $cliente       = ClientesController::codigoCliente($visita->CLIENTE ?? '');
        $clienteNombre = $this->nombreCliente($cliente);
        $tipo   = self::TIPOS[ClientesController::codigoCliente($visita->TIPO ?? '')] ?? '';
        $motivo = $this->descripcionMotivo($visita->MOTIVO ?? '');
        $editable = $this->puedeEditar($visita);
        $desde = $request->query('desde') === 'cliente' ? 'cliente' : '';

        return view('visitas.detalle', compact('visita', 'acciones', 'asuntos', 'codigo', 'cliente', 'clienteNombre', 'tipo', 'motivo', 'editable', 'desde'));
    }

    /** Modificar una visita: el mismo formulario que el alta, con sus datos. */
    public function editar(Request $request, string $codigo)
    {
        $visita = $this->api->obtenerDetalleVisita($codigo);
        abort_if(! $visita || ! isset($visita->CODIGO), 404, 'Visita no encontrada.');
        abort_unless($this->puedeEditar($visita), 403, 'Esta visita no es tuya.');

        $cliente     = ClientesController::codigoCliente($visita->CLIENTE ?? '');
        $comercial   = (int) session('comercial_id');
        $motivos     = $this->api->obtenerMotivosVisitas();
        $acciones    = $this->api->obtenerListaAccionesVisitas();
        $asuntos     = $this->api->obtenerListaAsuntosVisitas();
        $contactos   = $cliente ? $this->api->obtenerContactosCliente($cliente, $comercial) : [];
        $direcciones = $cliente ? $this->api->obtenerDireccionesCliente($cliente) : [];
        $clienteNombre = $this->nombreCliente($cliente);
        // Acciones y asuntos que ya tiene (para dejarlos marcados)
        $accionesVisita = collect($this->api->obtenerAccionesVisita($codigo))->map(fn ($a) => ClientesController::codigoCliente($a->ACCION ?? ''))->filter()->values()->all();
        $asuntosVisita  = collect($this->api->obtenerAsuntosVisita($codigo))->map(fn ($a) => ClientesController::codigoCliente($a->ASUNTO ?? ''))->filter()->values()->all();
        $desde = $request->query('desde') === 'cliente' ? 'cliente' : '';

        return view('visitas.crear', compact('cliente', 'comercial', 'motivos', 'acciones', 'asuntos', 'contactos', 'direcciones',
            'visita', 'codigo', 'clienteNombre', 'accionesVisita', 'asuntosVisita', 'desde'));
    }

    /** Guarda los cambios de una visita (la API no deja cambiar fecha, hora ni cliente). */
    public function actualizar(Request $request, string $codigo)
    {
        $visita = $this->api->obtenerDetalleVisita($codigo);
        abort_if(! $visita || ! isset($visita->CODIGO), 404, 'Visita no encontrada.');
        abort_unless($this->puedeEditar($visita), 403, 'Esta visita no es tuya.');

        $ok = $this->api->actualizarVisitaComercial([
            'codigo'            => $codigo,
            'proyecto'          => $request->input('proyecto') ?: '1',
            'tipo'              => $request->input('tipo', '0'),
            'motivo'            => $request->input('motivo') ?: '0',
            'comentario_motivo' => (string) $request->input('comentario_motivo', ''),
            'contacto'          => $request->input('contacto') ?: '0',
            'lineaDireccion'    => $request->input('lineaDireccion') ?: '0',
            'comentario'        => (string) $request->input('comentario', ''),
        ]);
        if (! $ok) {
            return back()->withInput()->with('error', 'No se pudo guardar la visita. Inténtalo de nuevo.');
        }

        $fallos = [];
        if (! $this->api->asignarAccionesVisita($codigo, (array) $request->input('acciones', []))) $fallos[] = 'las acciones';
        if (! $this->api->asignarAsuntosVisita($codigo, (array) $request->input('asuntos', [])))   $fallos[] = 'los asuntos';

        $ir = redirect()->route('visitas.detalle', array_filter(['codigo' => $codigo, 'desde' => $request->input('desde') === 'cliente' ? 'cliente' : null]));

        return $fallos
            ? $ir->with('error', 'Visita guardada, pero no se han podido guardar ' . implode(' ni ', $fallos) . '. Vuelve a intentarlo.')
            : $ir->with('success', 'Visita guardada.');
    }

    /** La modifica el comercial que la hizo o un administrador. */
    private function puedeEditar(object $visita): bool
    {
        $yo = (int) session('comercial_id');

        return in_array($yo, config('crm.admin_comerciales', [])) || (int) ($visita->VENDEDOR ?? 0) === $yo;
    }

    private function nombreCliente(string $cliente): string
    {
        if ($cliente === '') {
            return '';
        }
        $ficha = $this->api->obtenerCliente($cliente);

        return trim((string) ($ficha->DESCRIPCION ?? $ficha->descripcion ?? ''));
    }

    private function descripcionMotivo($codigo): string
    {
        $codigo = ClientesController::codigoCliente($codigo);
        if ($codigo === '' || $codigo === '0') {
            return '';
        }
        foreach ($this->api->motivosVisitasGuardados() as $m) {
            if (ClientesController::codigoCliente($m->CODIGO ?? '') === $codigo) {
                return (string) ($m->DESCRIPCION_MOTIVO ?? $codigo);
            }
        }

        return $codigo;
    }
}
