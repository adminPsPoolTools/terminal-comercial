<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class GastosController extends Controller
{
    /** Archivos que cuentan como justificante del gasto (activan PAGADO = 'S'). */
    private const JUSTIFICANTES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'pdf'];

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
            'pagado'         => '0',   // todos (ApiService::obtenerGastos los pide pagados y no pagados por separado); el filtro de documento se aplica aquí debajo
        ];

        $gastos = $this->api->obtenerGastos($filtros, $request->boolean('refrescar'));
        foreach ($gastos as $g) {
            $g->conDocumento = self::conDocumento($g);
        }
        // S = con documento, N = sin documento; T (Todos), vacío o cualquier otro valor = todos
        $documento = strtoupper(trim((string) $request->input('documento', 'T')));
        if (in_array($documento, ['S', 'N'], true)) {
            $gastos = array_values(array_filter($gastos, fn ($g) => $g->conDocumento === ($documento === 'S')));
        }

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
            // Fotos (se previsualizan) y documentos (se descargan)
            'ticket'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,heic,heif,pdf,doc,docx,xls,xlsx,odt,ods,txt', 'max:10240'],
        ], [
            'importe.regex' => 'El importe debe ser un número con hasta 2 decimales (p. ej. 12,50).',
            'ticket.mimes'  => 'El archivo tiene que ser una foto (jpg, png…), un PDF o un documento de Office.',
            'ticket.max'    => 'El archivo no puede pasar de 10 MB.',
        ]);

        $comercial = (int) session('comercial_id');
        // PAGADO es un check interno: 'S' = el gasto tiene su justificante (foto o PDF) subido.
        // No lo marca el usuario: se activa más abajo, cuando la subida ha terminado bien.
        $pagado = 'N';

        if ($codigo !== null) {
            $actual = $this->api->obtenerGasto($codigo);
            abort_if(! $actual || ! isset($actual->CODIGO), 404, 'Gasto no encontrado.');
            abort_unless($this->puedeVer($actual), 403, 'Este gasto no es tuyo.');
            $comercial = (int) ($actual->VENDEDOR ?? $comercial);   // el gasto sigue siendo de su comercial
            // Nunca se desactiva aquí; si ya tenía foto o PDF de antes, se pone al día
            $pagado = ($actual->PAGADO ?? 'N') === 'S' ? 'S' : 'N';
            if ($pagado === 'N') {
                $archivos = $this->api->archivosDe("gastos/{$codigo}", (array) ($actual->imagenes ?? []));
                $pagado = collect($archivos)->contains(fn ($a) => in_array($a->extension, self::JUSTIFICANTES, true)) ? 'S' : 'N';
            }
        }

        $campos = [
            'codigo'     => $codigo ?? 0,
            'gasto'      => $datos['gasto'],
            'mediocobro' => $datos['mediocobro'],
            'fecha'      => $this->fechaApi($datos['fecha']),
            'comentario' => trim((string) ($datos['comentario'] ?? '')),
            'importe'    => str_replace(',', '.', $datos['importe']),
            'vendedor'   => $comercial,
            'pagado'     => $pagado,
        ];
        $guardado = $this->api->guardarGasto($campos);

        if (! $guardado) {
            return back()->withInput()->with('error', 'No se pudo guardar el gasto. Inténtalo de nuevo.');
        }

        $this->api->olvidarGastos();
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

            // Subida correcta de una foto o un PDF → se activa el check interno
            if ($pagado !== 'S' && in_array($ext, self::JUSTIFICANTES, true)
                && ! $this->api->guardarGasto(['codigo' => $guardado, 'pagado' => 'S'] + $campos)) {
                $this->api->olvidarGastos();

                return redirect()->route('gastos.detalle', $guardado)
                    ->with('error', "{$mensaje} Pero no se pudo marcar como «con documento»: pulsa «Guardar cambios» para reintentarlo.");
            }
        }

        $this->api->olvidarGastos();   // ya con el ticket subido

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

    /** Check interno activado o, en gastos anteriores a él, que la API diga que hay archivos. */
    private static function conDocumento(object $gasto): bool
    {
        return ($gasto->PAGADO ?? 'N') === 'S' || ! empty($gasto->tieneArchivos);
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
