<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class GastosController extends Controller
{
    public function __construct(protected ApiService $api) {}

    public function index()
    {
        $comercial   = session('comercial_id');
        $tiposGasto  = $this->api->obtenerTiposGasto();
        $mediosCobro = $this->api->obtenerMediosCobro();

        return view('gastos.index', compact('comercial', 'tiposGasto', 'mediosCobro'));
    }

    public function list(Request $request)
    {
        $comercial = session('comercial_id');

        $filtros = [
            'comercial'      => $comercial,
            // La API lee fecha_gasto_desde / fecha_gasto_hasta (HG.FECHA BETWEEN ...);
            // con otros nombres el BETWEEN recibe NULL y nunca devuelve gastos.
            // Por defecto, el mes natural en curso (para no cargar todo el histórico)
            'fecha_gasto_desde' => $this->fechaApi($request->input('fecha_desde'), date('Y-m-01')),
            'fecha_gasto_hasta' => $this->fechaApi($request->input('fecha_hasta'), date('Y-m-t')),
            'comentario'     => $request->input('comentario', ''),
            'tipo_gasto'     => $request->input('tipo_gasto', '0'),
            'medio_cobro'    => $request->input('medio_cobro', '0'),
            // La API traduce pagado "1" → 'S' y cualquier otro valor → 'N' ("0" = todos)
            'pagado'         => $request->input('pagado', '0'),
        ];

        $gastos = $this->api->obtenerGastos($filtros);
        return view('gastos.list', compact('gastos', 'comercial'));
    }

    /** Alta de gasto. */
    public function crear()
    {
        return $this->ficha(null);
    }

    /** Consulta / edición de un gasto. */
    public function detalle(string $codigo)
    {
        $gasto = $this->api->obtenerGasto($codigo);
        abort_if(! $gasto || ! isset($gasto->CODIGO), 404, 'Gasto no encontrado.');
        abort_unless($this->puedeVer($gasto), 403, 'Este gasto no es tuyo.');

        $archivos = $this->api->archivosDe("gastos/{$codigo}", (array) ($gasto->imagenes ?? []));

        return $this->ficha($gasto, $archivos);
    }

    /** Guarda un gasto nuevo (codigo vacío) o existente, y sube el ticket si lo hay. */
    public function guardar(Request $request, ?string $codigo = null)
    {
        $datos = $request->validate([
            'fecha'      => ['required', 'date'],
            'gasto'      => ['required'],
            'mediocobro' => ['required'],
            'importe'    => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'comentario' => ['nullable', 'string', 'max:250'],
            'pagado'     => ['nullable', 'in:S,N'],
            // Fotos (se previsualizan) y documentos (se descargan)
            'ticket'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,heic,heif,pdf,doc,docx,xls,xlsx,odt,ods,txt', 'max:10240'],
        ], [
            'importe.regex' => 'El importe debe ser un número con hasta 2 decimales (p. ej. 12,50).',
            'ticket.mimes'  => 'El archivo tiene que ser una foto (jpg, png…), un PDF o un documento de Office.',
            'ticket.max'    => 'El archivo no puede pasar de 10 MB.',
        ]);

        $comercial = (int) session('comercial_id');
        $pagado = 'N';

        if ($codigo !== null) {
            $actual = $this->api->obtenerGasto($codigo);
            abort_if(! $actual || ! isset($actual->CODIGO), 404, 'Gasto no encontrado.');
            abort_unless($this->puedeVer($actual), 403, 'Este gasto no es tuyo.');
            $comercial = (int) ($actual->VENDEDOR ?? $comercial);   // el gasto sigue siendo de su comercial
            $pagado = ($actual->PAGADO ?? 'N') === 'S' ? 'S' : 'N';
        }
        // Solo administración marca un gasto como pagado
        if ($this->esAdmin() && isset($datos['pagado'])) {
            $pagado = $datos['pagado'];
        }

        $guardado = $this->api->guardarGasto([
            'codigo'     => $codigo ?? 0,
            'gasto'      => $datos['gasto'],
            'mediocobro' => $datos['mediocobro'],
            'fecha'      => $this->fechaApi($datos['fecha']),
            'comentario' => trim((string) ($datos['comentario'] ?? '')),
            'importe'    => str_replace(',', '.', $datos['importe']),
            'vendedor'   => $comercial,
            'pagado'     => $pagado,
        ]);

        if (! $guardado) {
            return back()->withInput()->with('error', 'No se pudo guardar el gasto. Inténtalo de nuevo.');
        }

        $mensaje = $codigo === null ? "Gasto {$guardado} creado." : "Gasto {$guardado} guardado.";

        if ($request->hasFile('ticket')) {
            $f = $request->file('ticket');
            $ext = strtolower($f->getClientOriginalExtension() ?: ($f->guessExtension() ?: 'bin'));
            $ext = $ext === 'jpeg' ? 'jpg' : $ext;
            $nombre = 'ticket-' . date('Ymd-His') . '.' . $ext;
            if (! $this->api->subirArchivo("gastos/{$guardado}", $f->getRealPath(), $nombre, $f->getMimeType() ?: 'image/jpeg')) {
                return redirect()->route('gastos.detalle', $guardado)
                    ->with('error', "{$mensaje} Pero no se pudo subir el ticket: vuelve a adjuntarlo.");
            }
            $mensaje .= ' Archivo adjuntado.';
        }

        return redirect()->route('gastos.detalle', $guardado)->with('ok', $mensaje);
    }

    private function ficha(?object $gasto, array $archivos = [])
    {
        return view('gastos.ficha', [
            'gasto'       => $gasto,
            'archivos'    => $archivos,
            'tiposGasto'  => $this->api->obtenerTiposGasto(),
            'mediosCobro' => $this->api->obtenerMediosCobro(),
            'esAdmin'     => $this->esAdmin(),
        ]);
    }

    private function esAdmin(): bool
    {
        return in_array((int) session('comercial_id'), config('crm.admin_comerciales', []));
    }

    private function puedeVer(object $gasto): bool
    {
        return $this->esAdmin() || (int) ($gasto->VENDEDOR ?? 0) === (int) session('comercial_id');
    }
}
