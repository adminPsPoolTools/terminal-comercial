<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

/**
 * Recursos Humanos: fichaje de empleados (antes recursos_humanos.php).
 *
 * Se entra con el código y la contraseña de EMPLEADO (API loginEmpleados, BD de RRHH), no con
 * la sesión de comercial. Los fichajes van a la app Recursos_humanos_TC (config crm.ws_rh):
 *   obtener_estado_actual.php  USER                       → ENTRADA | SALIDA | PARADA | CONTINUA
 *   insertar_estado.php        USER, TERMINAL, FECHA, HORA, COMENTARIO, LONGITUD, LATITUD, DIRECCION, TIPO
 */
class RrhhController extends Controller
{
    /** Desde cada estado, qué fichajes se permiten (igual que los botones del sistema antiguo). */
    public const TRANSICIONES = [
        ''         => ['ENTRADA'],
        'SALIDA'   => ['ENTRADA'],
        'ENTRADA'  => ['PARADA', 'SALIDA'],
        'CONTINUA' => ['PARADA', 'SALIDA'],
        'PARADA'   => ['CONTINUA'],
    ];

    public function __construct(protected ApiService $api) {}

    public function index()
    {
        if (! session()->has('rrhh_id')) {
            return view('rrhh.login');
        }

        return view('rrhh.index', [
            'usuario' => session('rrhh_id'),
            'nombre'  => session('rrhh_nombre'),
        ]);
    }

    /** Estado actual y botones permitidos (JSON). */
    public function estado()
    {
        abort_unless(session()->has('rrhh_id'), 401);

        $estado = $this->api->rrhhEstadoActual((int) session('rrhh_id'));
        if ($estado === null) {
            return response()->json(['ok' => false, 'mensaje' => 'No se puede conectar con Recursos Humanos. Inténtalo en unos minutos.'], 502);
        }

        return response()->json([
            'ok'         => true,
            'estado'     => $estado,
            // Estado desconocido: se permiten todos (como el sistema antiguo, que no bloqueaba nada)
            'permitidos' => self::TRANSICIONES[$estado] ?? ['ENTRADA', 'SALIDA', 'PARADA', 'CONTINUA'],
        ]);
    }

    /** Registra un fichaje. */
    public function fichar(Request $request)
    {
        abort_unless(session()->has('rrhh_id'), 401);

        $datos = $request->validate([
            'tipo'       => ['required', 'in:ENTRADA,SALIDA,PARADA,CONTINUA'],
            'comentario' => ['nullable', 'string', 'max:250'],
            'latitud'    => ['nullable', 'numeric', 'between:-90,90'],
            'longitud'   => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $empleado = (int) session('rrhh_id');
        $estado = $this->api->rrhhEstadoActual($empleado);
        if ($estado === null) {
            return response()->json(['ok' => false, 'mensaje' => 'No se puede conectar con Recursos Humanos. No se ha fichado.'], 502);
        }
        if (isset(self::TRANSICIONES[$estado]) && ! in_array($datos['tipo'], self::TRANSICIONES[$estado], true)) {
            return response()->json(['ok' => false, 'mensaje' => "No puedes fichar {$datos['tipo']} ahora (estado actual: " . ($estado ?: 'sin fichar') . ').'], 422);
        }

        $ok = $this->api->rrhhFichar([
            'USER'       => $empleado,
            'TERMINAL'   => '0',
            'FECHA'      => 'NOW',   // fecha y hora del servidor de RRHH, como el sistema antiguo
            'HORA'       => 'NOW',
            'COMENTARIO' => trim((string) ($datos['comentario'] ?? '')),
            'LONGITUD'   => isset($datos['longitud']) ? (string) $datos['longitud'] : '',
            'LATITUD'    => isset($datos['latitud']) ? (string) $datos['latitud'] : '',
            'DIRECCION'  => '',
            'TIPO'       => $datos['tipo'],
        ]);
        if (! $ok) {
            return response()->json(['ok' => false, 'mensaje' => 'Recursos Humanos no ha aceptado el fichaje. Inténtalo de nuevo.'], 502);
        }

        $nuevo = $this->api->rrhhEstadoActual($empleado) ?? $datos['tipo'];

        return response()->json([
            'ok'         => true,
            'mensaje'    => 'Fichaje registrado: ' . $datos['tipo'] . ' a las ' . now()->format('H:i'),
            'estado'     => $nuevo,
            'permitidos' => self::TRANSICIONES[$nuevo] ?? self::TRANSICIONES[''],
        ]);
    }

    /** Cierra solo la sesión de RRHH (la de comercial, si la hay, sigue abierta). */
    public function salir(Request $request)
    {
        $request->session()->forget(['rrhh_id', 'rrhh_nombre']);

        return session()->has('comercial_id') ? redirect()->route('rrhh.index') : redirect()->route('home');
    }
}
