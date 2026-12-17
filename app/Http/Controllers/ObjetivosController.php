<?php
namespace App\Http\Controllers;
use App\Services\ApiService;
use Illuminate\Http\Request;

class ObjetivosController extends Controller {
    public function __construct(protected ApiService $api) {}

    public function index(Request $request) {
        $desde = $this->fechaApi($request->input('fecha_desde'), date('Y') . '-01-01');
        $hasta = $this->fechaApi($request->input('fecha_hasta'), date('Y') . '-12-31');

        // La API rellena tablas temporales con dos procedimientos y devuelve los objetivos cuyo
        // periodo (objetivos_comerciales) cubre todo el rango pedido.
        $res = $this->api->listadoObjetivos([
            'fecha_desde' => $desde,
            'fecha_hasta' => $hasta,
            'comercial'   => (int) session('comercial_id'),
        ]);

        $error = $res === null;
        $datos = self::preparar((array) ($res->mensual ?? []), (array) ($res->extra->info ?? []));

        return view('objetivos.index', compact('desde', 'hasta', 'error', 'datos'));
    }

    /**
     * Mismos datos y totales que el «Listado objetivos» del terminal antiguo:
     *  - bloques: un cuadro por comercial y objetivo mensual (obtenido, falta, incentivo y, si los
     *    trae, la comparación con el año anterior: IMPORTE_INC_ANYO_ANTERIOR = obtenido entonces,
     *    PC_INC_ANYO_ANTERIOR = variación, INCENTIVO_EXTRA = incentivo por superarlo).
     *  - resto: los objetivos que no son mensuales.
     *  - total: todos los incentivos.
     * OJO: el campo OBJETIVO es el código del objetivo, NO la cantidad a alcanzar. La meta sale de
     * obtenido + lo que falta (DIFERENCIA).
     */
    public static function preparar(array $mensual, array $resto): object {
        $signo = self::signoFalta($resto);
        $falta = fn ($f) => max(0, $signo * (float) ($f->DIFERENCIA ?? 0));
        $n     = fn ($f, $campo) => (float) ($f->{$campo} ?? 0);

        $bloques = [];
        foreach ($mensual as $f) {
            $nombre = trim((string) ($f->NOMBRE ?? ''));
            $titulo = trim((string) ($f->OBJETIVO_DESCRIPCION ?? ''));
            $b = $bloques["{$nombre}|{$titulo}"] ??= (object) [
                'comercial' => $nombre, 'titulo' => $titulo, 'meses' => [], 'conAnterior' => false, 'incentivo' => 0, 'extra' => 0,
            ];
            $b->meses[] = $m = (object) [
                'mes'       => trim((string) ($f->MES_NOMBRE ?? '')),
                'obtenido'  => $n($f, 'VENDIDOS'),
                'falta'     => $falta($f),
                'incentivo' => $n($f, 'INCENTIVO'),
                'anterior'  => $n($f, 'IMPORTE_INC_ANYO_ANTERIOR'),
                'variacion' => $n($f, 'PC_INC_ANYO_ANTERIOR'),
                'extra'     => $n($f, 'INCENTIVO_EXTRA'),
            ];
            $b->conAnterior = $b->conAnterior || $m->anterior || $m->variacion || $m->extra;
            $b->incentivo += $m->incentivo;
            $b->extra     += $m->extra;
        }

        $filas = array_map(function ($f) use ($falta, $n) {
            $obtenido = $n($f, 'VENDIDOS');
            $queda    = $falta($f);

            return (object) [
                'comercial' => trim((string) ($f->NOMBRE ?? '')),
                'titulo'    => trim((string) ($f->OBJETIVO_DESCRIPCION ?? '')) ?: '—',
                'obtenido'  => $obtenido,
                'falta'     => $queda,
                'incentivo' => $n($f, 'INCENTIVO'),
                'pct'       => $obtenido + $queda > 0 ? max(0, min(100, $obtenido / ($obtenido + $queda) * 100)) : null,
            ];
        }, array_values($resto));

        $suma = fn ($lista, $campo) => array_sum(array_column($lista, $campo));
        $bloques = array_values($bloques);

        return (object) [
            'bloques'      => $bloques,
            'resto'        => $filas,
            'totalMensual' => $suma($bloques, 'incentivo') + $suma($bloques, 'extra'),
            'totalResto'   => $suma($filas, 'incentivo'),
            'total'        => $suma($bloques, 'incentivo') + $suma($bloques, 'extra') + $suma($filas, 'incentivo'),
        ];
    }

    /**
     * Signo con el que llega en DIFERENCIA lo que falta: el que tienen la mayoría de los objetivos
     * sin incentivo (no conseguidos). Si no hay datos, positivo.
     */
    private static function signoFalta(array $filas): int {
        $balance = 0;
        foreach ($filas as $f) {
            if ((float) ($f->INCENTIVO ?? 0) == 0.0) {
                $balance += (float) ($f->DIFERENCIA ?? 0) <=> 0;
            }
        }

        return $balance < 0 ? -1 : 1;
    }
}
