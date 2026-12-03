<?php

namespace App\Support;

/**
 * Enlace de seguimiento de un envío (Tipsa, Dachser…) a partir de la cabecera de un albarán
 * (API obtenerInformacionAlbaran: DESCRIPCION_AGENCIA, NEXPEDICION, LINK_SEGUIMIENTO).
 *
 * La API lo monta como AGENCIAT.LINK_SEGUIMIENTO . TIQUETS.NEXPEDICION. Aquí además:
 *  - acepta enlaces guardados sin "https://" (www.tip-sa.com/…);
 *  - si el enlace lleva {expedicion} o %s, sustituye ahí el número en vez de añadirlo al final;
 *  - si la agencia no tiene enlace en Gesplanet, usa el de config('crm.seguimiento_agencias')
 *    buscando su nombre (TIPSA, DACHSER…) en la descripción de la agencia;
 *  - devuelve el motivo cuando no hay enlace, para enseñarlo en pantalla.
 */
class Seguimiento
{
    public static function de(?object $albaran): object
    {
        $agencia    = trim((string) ($albaran->DESCRIPCION_AGENCIA ?? ''));
        $expedicion = trim((string) ($albaran->NEXPEDICION ?? ''));
        $link       = trim((string) ($albaran->LINK_SEGUIMIENTO ?? ''));

        if ($link === '' && $agencia !== '') {
            foreach ((array) config('crm.seguimiento_agencias', []) as $nombre => $url) {
                if ($url && stripos($agencia, (string) $nombre) !== false) {
                    $link = trim((string) $url);
                    break;
                }
            }
        }

        $url = null;
        $motivo = null;

        if ($agencia === '' && $expedicion === '') {
            $motivo = 'Sin agencia ni número de expedición.';
        } elseif ($expedicion === '') {
            $motivo = 'El albarán aún no tiene número de expedición.';
        } elseif ($link === '') {
            $motivo = $agencia !== ''
                ? "La agencia {$agencia} no tiene enlace de seguimiento en Gesplanet."
                : 'El albarán no tiene agencia de transporte asignada.';
        } else {
            if (! preg_match('#^https?://#i', $link)) {
                $link = 'https://' . ltrim($link, '/');
            }
            $num = rawurlencode($expedicion);
            $url = preg_match('/\{expedicion\}|%s/i', $link)
                ? preg_replace('/\{expedicion\}|%s/i', $num, $link)
                : $link . $num;
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                $url = null;
                $motivo = 'El enlace de seguimiento de la agencia no es válido.';
            }
        }

        return (object) compact('agencia', 'expedicion', 'url', 'motivo');
    }
}
