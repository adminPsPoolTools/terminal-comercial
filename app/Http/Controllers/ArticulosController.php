<?php
namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ArticulosController extends Controller
{
    /** Resultados por página que devuelve la API (fijo en ArticulosController@buscarArticulos de la API). */
    const POR_PAGINA = 100;

    /** Lado mayor de la miniatura, en px (se ve a 56–64 px; el doble para pantallas retina). */
    const MINIATURA = 160;

    public function __construct(protected ApiService $api) {}

    public function index()
    {
        $comercial = session('comercial_id');
        return view('articulos.index', compact('comercial'));
    }

    public function list(Request $request)
    {
        $comercial = session('comercial_id');
        $pagina    = max(1, (int) $request->input('pagina', 1));
        // La API lee "filtro" y "pagina" (sin "pagina" calcula SKIP negativo y falla)
        $articulos = $this->api->buscarArticulos([
            'filtro' => trim((string) $request->input('busqueda', '')),
            'pagina' => $pagina,
        ]);
        $hayMas = count($articulos) >= self::POR_PAGINA;
        $base = ($pagina - 1) * self::POR_PAGINA;          // artículos de los bloques anteriores
        $desdeFinal = $request->boolean('final');          // se llega retrocediendo desde el bloque siguiente

        return view('articulos.list', compact('articulos', 'comercial', 'pagina', 'hayMas', 'base', 'desdeFinal'));
    }

    /**
     * Precio de un artículo (JSON). La búsqueda de la API solo trae código y descripción,
     * así que cada fila lo pide aparte al verse en pantalla. Se cachea 1 hora porque
     * obtenerDetalleArticulo es pesado en la API.
     */
    public function resumen(Request $request)
    {
        $codigo = $this->codigo($request);
        $r = $this->resumenArticulo($codigo);
        if ($r === null) {
            return response()->json(['ok' => false], 502);
        }

        return response()->json([
            'ok'   => true,
            'pvp'  => $r['pvp'],
            'precio' => $r['pvp'] !== null ? number_format($r['pvp'], 2, ',', '.') . ' €' : null,
        ])->header('Cache-Control', 'private, max-age=600');
    }

    /** Miniatura de la foto del artículo (se genera una vez y se guarda). */
    /**
     * Miniatura de la foto del artículo. Las fotos están en
     * {crm.url_fotos_articulos}{codigo}/{codigo}.jpg; se descarga una vez, se reduce a MINIATURA px
     * y se guarda 7 días. Los artículos sin foto se recuerdan 1 día para no volver a preguntar.
     */
    public function foto(Request $request)
    {
        $codigo = $this->codigo($request);
        $disco = Storage::disk('local');
        $base = 'archivos-cache/articulos/' . md5($codigo);
        $mini = "{$base}-" . self::MINIATURA . '.jpg';
        $sinFoto = "{$base}.sin-foto";
        $reciente = fn (string $p, int $dias) => $disco->exists($p) && $disco->lastModified($p) > time() - $dias * 86400;

        if (! $reciente($mini, 7)) {
            abort_if($reciente($sinFoto, 1), 404);

            $datos = $this->descargarFoto($codigo);
            if ($datos === false) {                      // no tiene foto
                $disco->put($sinFoto, '');
                $disco->delete($mini);
                abort(404);
            }
            if ($datos === null) {                       // el servidor de fotos no responde
                abort_unless($disco->exists($mini), 404); // se sirve la miniatura antigua si la hay
            } else {
                $disco->put($mini, $this->miniatura($datos) ?? $datos);
                $disco->delete($sinFoto);
            }
        }

        return response()->file($disco->path($mini), [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Foto original: {codigo}/{codigo}.jpg y, si no existe, la primera imagen del listado de la
     * carpeta {codigo}/ (por si está en .png, .JPG…). false = sin foto; null = error del servidor.
     */
    private function descargarFoto(string $codigo): string|false|null
    {
        $carpeta = rtrim((string) config('crm.url_fotos_articulos'), '/') . '/' . rawurlencode($codigo) . '/';

        [$status, $datos] = $this->descargar($carpeta . rawurlencode($codigo) . '.jpg');
        if ($status === 200 && $this->esImagen($datos)) {
            return $datos;
        }
        if ($status !== 404) {
            return null;
        }

        [$status, $html] = $this->descargar($carpeta);
        if ($status === 404) {
            return false;
        }
        if ($status !== 200) {
            return null;
        }
        if (! preg_match('/href="([^"?\/]+\.(?:jpe?g|png|gif|webp))"/i', $html, $m)) {
            return false;
        }
        [$status, $datos] = $this->descargar($carpeta . $m[1]);   // el href ya viene codificado

        return $status === 200 && $this->esImagen($datos) ? $datos : ($status === 404 ? false : null);
    }

    /** GET sencillo: [estado HTTP (0 = sin conexión), cuerpo]. */
    private function descargar(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_USERAGENT      => (string) config('crm.api_user_agent', 'CRM Comercial Ps-pool'),
        ]);
        $cuerpo = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return [$cuerpo === false ? 0 : $status, is_string($cuerpo) ? $cuerpo : ''];
    }

    private function esImagen(string $datos): bool
    {
        return $datos !== '' && @getimagesizefromstring($datos) !== false;
    }

    /**
     * Disponibilidad de N unidades (JSON) con el texto de Gesplanet:
     * estado = disponible ("Disponible") | fecha ("Disponible el dd/mm/aaaa") | consultar.
     */
    public function disponibilidad(Request $request)
    {
        $codigo = $this->codigo($request);
        $unidades = (float) str_replace(',', '.', (string) $request->input('unidades', 1));
        if ($unidades <= 0 || $unidades > 99999) {
            return response()->json(['ok' => false, 'mensaje' => 'Indica una cantidad válida.'], 422);
        }

        $unidades = floor($unidades) == $unidades ? (int) $unidades : $unidades;

        // 1º el endpoint de siempre (obtener_disponibilidad_articulo.php); si no responde, la API
        // (mismo procedimiento DISPONIBILIDAD_ARTICULO de Gesplanet, campo DISPONIBILIDAD).
        $origen = 'web';
        $d = $this->disponibilidadWeb($codigo, $unidades);
        if ($d === null) {
            $origen = 'api';
            $api = $this->api->obtenerDisponibilidadArticulo($codigo, $unidades);
            $d = $api ? [
                'disponibilidad' => trim((string) ($api->DISPONIBILIDAD ?? '')),
                'proxima'        => trim((string) ($api->FECHA_PROXIMA_DISPONIBILIDAD ?? '')),
            ] : null;
        }
        if ($d === null) {
            return response()->json(['ok' => false, 'mensaje' => 'No se pudo consultar la disponibilidad.'], 502);
        }

        // Textos de Gesplanet: "Disponible", "Disponible el 2026-12-17", "Consulte disponibilidad" o vacío
        $texto = $d['disponibilidad'];
        if (preg_match('/^disponible$/i', $texto)) {
            $estado = 'disponible';
        } elseif (preg_match('/^disponible el (\d{4}-\d{2}-\d{2})/i', $texto, $m)) {
            $estado = 'fecha';
            $texto  = 'Disponible el ' . $this->fecha($m[1]);
        } else {
            $estado = 'consultar';
            $texto  = $texto !== '' ? $texto : 'Consulte disponibilidad';
        }

        $proxima = $this->fecha($d['proxima']);
        $extra = $proxima && ! str_contains($texto, $proxima) ? 'Próxima disponibilidad: ' . $proxima : '';

        return response()->json([
            'ok'        => true,
            'estado'    => $estado,
            'texto'     => $texto,
            'extra'     => $extra,
            'unidades'  => $unidades,
            'gesplanet' => $d + ['origen' => $origen],   // valores tal cual, para comprobar
        ]);
    }

    /**
     * Disponibilidad desde el endpoint del sistema antiguo (config crm.url_disponibilidad).
     * Devuelve HTML con: $("#div_articulos_datos").data("disponibilidad",'…') y
     * .data("proxima_disponibilidad",'…'). null si no responde o no trae esos datos.
     */
    private function disponibilidadWeb(string $codigo, int|float $unidades): ?array
    {
        $base = (string) config('crm.url_disponibilidad');
        if ($base === '' || ! function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init($base . (str_contains($base, '?') ? '&' : '?') . http_build_query(['articulo' => $codigo, 'unidades' => $unidades]));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_USERAGENT      => (string) config('crm.api_user_agent', 'CRM Comercial Ps-pool'),
        ]);
        $html = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (! is_string($html) || $status !== 200
            || ! preg_match('/data\(\s*"disponibilidad"\s*,\s*\'([^\']*)\'/', $html, $disp)) {
            return null;
        }
        preg_match('/data\(\s*"proxima_disponibilidad"\s*,\s*\'([^\']*)\'/', $html, $prox);

        $limpiar = fn (string $s) => trim(html_entity_decode(mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252'), ENT_QUOTES, 'UTF-8'));

        return ['disponibilidad' => $limpiar($disp[1]), 'proxima' => $limpiar($prox[1] ?? '')];
    }

    /** ['pvp' => ?float] cacheado 1 hora; null si la API no responde. */
    private function resumenArticulo(string $codigo): ?array
    {
        $clave = 'articulo-resumen-' . md5($codigo);
        if (($r = Cache::get($clave)) !== null) {
            return $r;
        }

        $d = $this->api->obtenerDetalleArticulo($codigo);
        if ($d === null) {
            return null;   // no se cachea: puede ser un fallo puntual de la API
        }

        $r = ['pvp' => isset($d->PVP) && is_numeric($d->PVP) ? round((float) $d->PVP, 2) : null];
        Cache::put($clave, $r, now()->addHour());

        return $r;
    }

    /** Reduce la imagen a MINIATURA px (JPEG con fondo blanco). null si GD no puede leerla. */
    private function miniatura(string $datos): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! ($img = @imagecreatefromstring($datos))) {
            return null;
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $escala = min(1, self::MINIATURA / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $escala)), max(1, (int) round($h * $escala))];

        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));   // PNG transparentes sobre blanco
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($out, null, 82);
        $jpg = ob_get_clean();

        return $jpg ?: null;
    }

    /** Código de artículo de ?codigo= (texto libre de Gesplanet). */
    private function codigo(Request $request): string
    {
        $codigo = trim((string) $request->query('codigo', ''));
        abort_if($codigo === '' || mb_strlen($codigo) > 40, 404);

        return $codigo;
    }

    private function fecha(mixed $valor): ?string
    {
        $t = $valor ? strtotime((string) $valor) : false;

        return $t && date('Y', $t) > 1900 ? date('d/m/Y', $t) : null;
    }
}
