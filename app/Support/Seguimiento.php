<?php

namespace App\Support;

/**
 * Enlace de seguimiento de un envío a partir de la cabecera de un albarán
 * (API obtenerInformacionAlbaran: CODIGO_TIQUET, AGENCIA, DESCRIPCION_AGENCIA, NEXPEDICION,
 * LINK_SEGUIMIENTO, LINEADIRECCIONENVIO…).
 *
 * 1) Reglas por agencia de config('crm.seguimiento_agencias'), copiadas de la web antigua
 *    (informe_albaran.php), que NO usa el nº de expedición sino el albarán y el CP de entrega:
 *      TIPSA (6141) → https://www.tip-sa.com/cliente/datos.php?id=0030126141 {albarán} {CP entrega}
 *      TDN          → http://tracking.tdnonline.com/…?REFERENCIA={albarán}&Aceptar=Aceptar
 * 2) Si ninguna regla encaja: AGENCIAT.LINK_SEGUIMIENTO + NEXPEDICION (como la API en
 *    Pedido::obtenerTrackings()).
 *
 * Marcadores de las reglas: {albaran}, {cp}, {agencia_num} (número entre paréntesis del nombre
 * de la agencia, "TIPSA (6141)" → 6141, o el código de agencia), {expedicion}.
 */
class Seguimiento
{
    /**
     * @param callable|null $cpEntrega fn(): ?string  CP de la dirección de entrega; solo se llama
     *                                 si la regla de la agencia lo necesita (evita llamadas a la API).
     */
    public static function de(?object $albaran, ?callable $cpEntrega = null, ?string $codigo = null): object
    {
        $agencia    = trim((string) ($albaran->DESCRIPCION_AGENCIA ?? ''));
        $expedicion = trim((string) ($albaran->NEXPEDICION ?? ''));
        $numAlbaran = trim((string) ($albaran->CODIGO_TIQUET ?? $codigo ?? ''));
        $url = null;
        $motivo = null;

        if ($agencia === '' && $expedicion === '') {
            return (object) ['agencia' => '', 'expedicion' => '', 'url' => null, 'motivo' => 'Sin agencia de transporte.', 'interno' => false];
        }

        // 0) Dachser (Azkar): página propia del terminal que consulta su API con el nº de albarán
        if (self::esDachser($albaran, $agencia)) {
            $interno = true;
            $fecha = self::fecha($albaran->FECHA ?? null);
            if ($numAlbaran === '') {
                $motivo = 'Falta el nº de albarán para el seguimiento.';
            } elseif ($fecha && $fecha < (string) config('crm.dachser.desde', '2026-01-01')) {
                $motivo = 'El seguimiento de Dachser solo está disponible para envíos desde ' . date('Y', strtotime((string) config('crm.dachser.desde'))) . '.';
            } elseif (! app(\App\Services\DachserService::class)->configurado()) {
                $motivo = 'Falta configurar la clave de la API de Dachser.';
            } else {
                $url = route('albaranes.seguimiento', $numAlbaran);
            }

            return (object) compact('agencia', 'expedicion', 'url', 'motivo', 'interno');
        }
        $interno = false;

        // 1) Reglas por agencia (como la web antigua)
        foreach ((array) config('crm.seguimiento_agencias', []) as $nombre => $plantilla) {
            if ($agencia === '' || stripos($agencia, (string) $nombre) === false) {
                continue;
            }
            if (! $plantilla) {
                $motivo = (string) config('crm.seguimiento_sin_enlace.' . $nombre, "No hay enlace de seguimiento configurado para {$nombre}.");
                break;
            }
            $valores = ['albaran' => $numAlbaran, 'expedicion' => $expedicion, 'agencia_num' => self::numeroAgencia($albaran, $agencia)];
            if (str_contains($plantilla, '{cp}')) {
                $valores['cp'] = trim((string) ($cpEntrega ? $cpEntrega() : ($albaran->CP_CLIENTE ?? '')));
            }
            $faltan = array_keys(array_filter($valores, fn ($v, $k) => $v === '' && str_contains($plantilla, '{' . $k . '}'), ARRAY_FILTER_USE_BOTH));
            if ($faltan) {
                $motivo = 'Falta ' . implode(', ', array_map(fn ($k) => ['albaran' => 'el nº de albarán', 'cp' => 'el código postal de entrega', 'agencia_num' => 'el número de cliente de la agencia', 'expedicion' => 'el nº de expedición'][$k], $faltan)) . ' para el seguimiento.';
                break;
            }
            $url = self::rellenar($plantilla, $valores);
            break;
        }

        // 2) Enlace de la agencia en Gesplanet + nº de expedición
        if ($url === null && $motivo === null) {
            $link = trim((string) ($albaran->LINK_SEGUIMIENTO ?? ''));
            if ($expedicion === '' && $link === '') {
                $motivo = 'Esta agencia no tiene seguimiento en línea.';
            } elseif ($expedicion === '') {
                $motivo = 'El albarán aún no tiene número de expedición.';
            } elseif ($link === '') {
                $motivo = $agencia !== '' ? "La agencia {$agencia} no tiene enlace de seguimiento." : 'El albarán no tiene agencia de transporte asignada.';
            } else {
                if (! preg_match('#^https?://#i', $link)) {
                    $link = 'https://' . ltrim($link, '/');
                }
                $url = preg_match('/\{expedicion\}|%s/i', $link)
                    ? preg_replace('/\{expedicion\}|%s/i', rawurlencode($expedicion), $link)
                    : $link . rawurlencode($expedicion);
            }
        }

        if ($url !== null && ! filter_var($url, FILTER_VALIDATE_URL)) {
            $url = null;
            $motivo = 'El enlace de seguimiento de la agencia no es válido.';
        }

        return (object) compact('agencia', 'expedicion', 'url', 'motivo', 'interno');
    }

    /** Dachser: por código de agencia en Gesplanet (5) o por nombre (DACHSER, AZKAR). */
    public static function esDachser(?object $albaran, string $agencia): bool
    {
        $codigo = trim((string) ($albaran->AGENCIA ?? ''));
        if ($codigo !== '' && $codigo === trim((string) config('crm.dachser.codigo_agencia'))) {
            return true;
        }
        foreach ((array) config('crm.dachser.nombres', []) as $n) {
            if ($agencia !== '' && stripos($agencia, $n) !== false) {
                return true;
            }
        }

        return false;
    }

    /** Fecha del albarán a aaaa-mm-dd (acepta aaaa-mm-dd, dd/mm/aaaa y dd.mm.aaaa). */
    private static function fecha($f): ?string
    {
        $f = trim((string) $f);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $f, $m)) return "$m[1]-$m[2]-$m[3]";
        if (preg_match('#^(\d{1,2})[./-](\d{1,2})[./-](\d{4})#', $f, $m)) return sprintf('%s-%02d-%02d', $m[3], $m[2], $m[1]);

        return null;
    }

    /** "TIPSA (6141)" → "6141"; si no lo lleva en el nombre, el código de agencia del albarán. */
    private static function numeroAgencia(?object $albaran, string $agencia): string
    {
        if (preg_match('/\((\d+)\)/', $agencia, $m)) {
            return $m[1];
        }

        return trim((string) ($albaran->AGENCIA ?? ''));
    }

    /** Sustituye los marcadores; los valores y los espacios de la plantilla van codificados (%20). */
    private static function rellenar(string $plantilla, array $valores): string
    {
        $url = preg_replace_callback('/\{(\w+)\}/', fn ($m) => rawurlencode((string) ($valores[$m[1]] ?? '')), $plantilla);

        return str_replace(' ', '%20', $url);
    }
}
