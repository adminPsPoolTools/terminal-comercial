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
        return view('articulos.list', compact('articulos', 'comercial', 'pagina', 'hayMas'));
    }

    /**
     * Precio y foto de un artículo (JSON). La búsqueda de la API solo trae código y descripción,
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
            'foto' => $r['foto'] ? route('articulos.foto', ['codigo' => $codigo]) : null,
        ])->header('Cache-Control', 'private, max-age=600');
    }

    /** Miniatura de la foto del artículo (se genera una vez y se guarda). */
    public function foto(Request $request)
    {
        $codigo = $this->codigo($request);
        $r = $this->resumenArticulo($codigo);
        abort_unless($r && $r['foto'], 404);

        $disco = Storage::disk('local');
        $mini = 'archivos-cache/articulos/' . md5($r['foto']) . '-' . self::MINIATURA . '.jpg';

        if (! $disco->exists($mini)) {
            $datos = $this->api->obtenerArchivo('articulos', $r['foto']);
            if ($datos === null) {                       // la copia de la API ha caducado: volver a traerla
                $this->api->obtenerArchivos('articulos');
                $datos = $this->api->obtenerArchivo('articulos', $r['foto']);
            }
            abort_if($datos === null, 404);
            $disco->put($mini, $this->miniatura($datos) ?? $datos);
        }

        return response()->file($disco->path($mini), [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    /**
     * Disponibilidad de N unidades (JSON), ya interpretada para la pantalla:
     * estado = disponible | parcial | sin_stock | sin_control.
     */
    public function disponibilidad(Request $request)
    {
        $codigo = $this->codigo($request);
        $unidades = (float) str_replace(',', '.', (string) $request->input('unidades', 1));
        if ($unidades <= 0 || $unidades > 99999) {
            return response()->json(['ok' => false, 'mensaje' => 'Indica una cantidad válida.'], 422);
        }

        $d = $this->api->obtenerDisponibilidadArticulo($codigo, $unidades);
        if ($d === null) {
            return response()->json(['ok' => false, 'mensaje' => 'No se pudo consultar la disponibilidad.'], 502);
        }

        $stock = isset($d->STOCK_DISPONIBLE) && is_numeric($d->STOCK_DISPONIBLE) ? (float) $d->STOCK_DISPONIBLE : null;
        $fechaProxima = $this->fecha($d->FECHA_PROXIMA_DISPONIBILIDAD ?? null);
        $dias = isset($d->MINIMO_DIAS_DISPONIBILIDAD) && is_numeric($d->MINIMO_DIAS_DISPONIBILIDAD) ? (int) $d->MINIMO_DIAS_DISPONIBILIDAD : null;
        $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');

        if (strtoupper(trim((string) ($d->NO_CONTROLAR_STOCK ?? ''))) === 'S') {
            [$estado, $texto] = ['sin_control', 'Disponible (no lleva control de stock)'];
        } elseif ($stock !== null && $stock >= $unidades) {
            [$estado, $texto] = ['disponible', 'Disponible · ' . $n($stock) . ' en stock'];
        } elseif ($stock !== null && $stock > 0) {
            [$estado, $texto] = ['parcial', 'Solo ' . $n($stock) . ' disponibles de ' . $n($unidades)];
        } else {
            [$estado, $texto] = ['sin_stock', 'Sin stock disponible'];
        }

        $extra = [];
        if (in_array($estado, ['parcial', 'sin_stock'], true)) {
            if ($fechaProxima) {
                $extra[] = 'Próxima disponibilidad: ' . $fechaProxima;
            }
            if ($dias !== null && $dias > 0) {
                $extra[] = "Plazo mínimo: {$dias} " . ($dias === 1 ? 'día' : 'días');
            }
        }

        return response()->json([
            'ok'       => true,
            'estado'   => $estado,
            'texto'    => $texto,
            'extra'    => implode(' · ', $extra),
            'unidades' => $unidades,
            'stock'    => $stock,
            // Valores tal cual de Gesplanet, para comprobar la interpretación
            'gesplanet' => [
                'DISPONIBILIDAD' => $d->DISPONIBILIDAD ?? null,
                'STOCK_DISPONIBLE' => $d->STOCK_DISPONIBLE ?? null,
                'FECHA_PROXIMA_DISPONIBILIDAD' => $d->FECHA_PROXIMA_DISPONIBILIDAD ?? null,
                'MINIMO_DIAS_DISPONIBILIDAD' => $d->MINIMO_DIAS_DISPONIBILIDAD ?? null,
                'NO_CONTROLAR_STOCK' => $d->NO_CONTROLAR_STOCK ?? null,
            ],
        ]);
    }

    /** ['pvp' => ?float, 'foto' => ?nombre de archivo] cacheado 1 hora; null si la API no responde. */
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

        $foto = collect((array) ($d->imagenes ?? []))
            ->map(fn ($u) => basename(rawurldecode(parse_url((string) $u, PHP_URL_PATH) ?: (string) $u)))
            ->first(fn ($f) => preg_match('/\.(jpe?g|png|gif|webp|bmp)$/i', $f));

        $r = [
            'pvp'  => isset($d->PVP) && is_numeric($d->PVP) ? round((float) $d->PVP, 2) : null,
            'foto' => $foto ?: null,
        ];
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
