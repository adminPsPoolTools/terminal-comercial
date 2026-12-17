<?php
namespace App\Http\Controllers;
use App\Services\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ObjetivosController extends Controller {
    public function __construct(protected ApiService $api) {}

    public function index(Request $request) {
        $comercial = (int) session('comercial_id');
        $anio      = (int) $request->input('anio', date('Y'));
        if ($anio < 2000 || $anio > 2100) {
            $anio = (int) date('Y');
        }

        // La API ejecuta RELLENAR_TMPLSTOBJETIVOSMESES(fecha_desde, fecha_hasta, comercial)
        // y devuelve los objetivos cuyo periodo (objetivos_comerciales) cubre el rango.
        $res = $this->api->listadoObjetivos([
            'fecha_desde' => $this->fechaApi("01/01/{$anio}"),
            'fecha_hasta' => $this->fechaApi("31/12/{$anio}"),
            'comercial'   => $comercial,
        ]);

        $error        = $res === null;
        $resumen      = (array) ($res->extra->info ?? []);
        $importeExtra = $res->extra->importeTotal ?? null;

        $objetivos = self::agrupar($resumen, (array) ($res->mensual ?? []));

        return view('objetivos.index', compact('anio', 'resumen', 'importeExtra', 'objetivos', 'error'));
    }

    /**
     * Une el resumen anual y el detalle mensual de cada objetivo:
     * [slug => {nombre, resumen[], meses[], objetivo, vendido, diferencia, incentivo, extra, pct}].
     * Un objetivo puede tener varias filas de resumen (una por comercial): los totales las suman.
     */
    public static function agrupar(array $resumen, array $mensual): array {
        $grupos = [];
        foreach (['resumen' => $resumen, 'meses' => $mensual] as $parte => $filas) {
            foreach ($filas as $fila) {
                $nombre = trim((string) ($fila->OBJETIVO_DESCRIPCION ?? '')) ?: 'Sin nombre';
                $grupos[$nombre] ??= (object) ['nombre' => $nombre, 'resumen' => [], 'meses' => []];
                $grupos[$nombre]->{$parte}[] = $fila;
            }
        }

        $salida = [];
        foreach ($grupos as $g) {
            $suma = fn ($campo) => array_sum(array_map(fn ($r) => (float) ($r->{$campo} ?? 0), $g->resumen));
            $g->objetivo   = $suma('OBJETIVO');
            $g->vendido    = $suma('VENDIDOS');
            $g->diferencia = $suma('DIFERENCIA');
            $g->incentivo  = $suma('INCENTIVO');
            $g->extra      = $suma('INCENTIVO_EXTRA');
            $g->pct        = $g->objetivo > 0 ? round($g->vendido / $g->objetivo * 100, 1) : null;

            $slug = $base = Str::slug($g->nombre) ?: 'objetivo';
            for ($n = 2; isset($salida[$slug]); $n++) {
                $slug = "{$base}-{$n}";
            }
            $salida[$slug] = $g;
        }

        return $salida;
    }
}
