<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Support\Facades\Storage;

/**
 * Archivos subidos al terminal (tickets de gastos y, más adelante, solicitudes, expedientes…).
 *
 * El original vive en la carpeta compartida de Gesplanet, en {modulo}/{codigo}/{archivo}; se sube
 * con ApiService::subirArchivo() y se lee con la API (obtenerArchivos + obtenerArchivo). Aquí se
 * sirve desde una ruta propia del terminal, sin depender de la web antigua, y se guarda una copia
 * en storage/app/archivos-cache para no volver a pedirlo a la API cada vez.
 */
class ArchivosController extends Controller
{
    /** Carpetas que el terminal puede leer. Añade aquí cada módulo nuevo que suba archivos. */
    public const MODULOS = ['gastos', 'solicitudes_presupuestos', 'expedientes', 'agendas', 'visitas', 'incidencias'];

    private const TIPOS = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'bmp' => 'image/bmp', 'heic' => 'image/heic', 'pdf' => 'application/pdf',
    ];

    public function __construct(protected ApiService $api) {}

    public function ver(string $modulo, string $codigo, string $archivo)
    {
        abort_unless(in_array($modulo, self::MODULOS, true), 404);
        abort_if($archivo !== basename($archivo) || str_starts_with($archivo, '.'), 404);
        $this->autorizar($modulo, $codigo);

        $ruta = "{$modulo}/{$codigo}";
        $cache = "archivos-cache/{$ruta}/{$archivo}";
        $disco = Storage::disk('local');

        if (! $disco->exists($cache)) {
            $datos = $this->api->obtenerArchivo($ruta, $archivo);
            if ($datos === null) {
                // La API solo guarda copias temporales: obtenerArchivos() las vuelve a traer
                // desde la carpeta compartida de Gesplanet.
                $this->api->obtenerArchivos($ruta);
                $datos = $this->api->obtenerArchivo($ruta, $archivo);
            }
            abort_if($datos === null, 404, 'Archivo no encontrado.');
            $disco->put($cache, $datos);
        }

        $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));

        return response()->file($disco->path($cache), [
            'Content-Type'           => self::TIPOS[$ext] ?? 'application/octet-stream',
            'Content-Disposition'    => (isset(self::TIPOS[$ext]) ? 'inline' : 'attachment') . '; filename="' . $archivo . '"',
            'Cache-Control'          => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Cada módulo decide quién ve sus archivos. Gastos: el comercial del gasto o un administrador. */
    private function autorizar(string $modulo, string $codigo): void
    {
        $admin = in_array((int) session('comercial_id'), config('crm.admin_comerciales', []));

        if ($modulo === 'gastos' && ! $admin) {
            $gasto = $this->api->obtenerGasto($codigo);
            abort_unless($gasto && (int) ($gasto->VENDEDOR ?? 0) === (int) session('comercial_id'), 403);
        }
    }
}
