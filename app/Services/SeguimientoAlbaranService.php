<?php

namespace App\Services;

use App\Support\Seguimiento;

/**
 * Datos de seguimiento de un albarán para la API externa y la página pública:
 * agencia, enlace de seguimiento y, si es Dachser (Azkar), estado e historial de su API.
 */
class SeguimientoAlbaranService
{
    public function __construct(protected ApiService $api, protected DachserService $dachser) {}

    /**
     * @param string|null $transportista "dachser" para no leer el albarán en Gesplanet
     *                                   (útil si quien llama ya sabe la agencia).
     * @return array{ok: bool, http?: int, error?: string, ...}
     */
    public function datos(string $codigo, ?string $transportista = null): array
    {
        $forzarDachser = strtolower((string) $transportista) === 'dachser';
        $cabecera = $forzarDachser ? null : $this->api->obtenerDetalleAlbaran($codigo);

        if (! $forzarDachser && ! $cabecera) {
            return ['ok' => false, 'http' => 502, 'error' => 'No se ha podido leer el albarán en Gesplanet (no existe o la API no responde).'];
        }

        $agencia = trim((string) ($cabecera->DESCRIPCION_AGENCIA ?? ($forzarDachser ? 'DACHSER' : '')));
        $esDachser = $forzarDachser || Seguimiento::esDachser($cabecera, $agencia);

        $base = [
            'ok'            => true,
            'albaran'       => $codigo,
            'fecha'         => $cabecera->FECHA ?? null,
            'agencia'       => $agencia !== '' ? $agencia : null,
            'transportista' => $esDachser ? 'dachser' : $this->transportista($agencia),
            'expedicion'    => trim((string) ($cabecera->NEXPEDICION ?? '')) ?: null,
        ];

        if (! $esDachser) {
            $seg = Seguimiento::de($cabecera, fn () => $this->api->cpEntregaAlbaran($cabecera), $codigo);

            return $base + [
                'encontrado'      => null,   // solo Dachser da el estado; el resto, solo el enlace de la agencia
                'url_seguimiento' => $seg->url,
                'mensaje'         => $seg->url ? null : $seg->motivo,
                'estado'          => null,
                'entregado'       => null,
                'envio'           => null,
                'historial'       => [],
            ];
        }

        // Dachser: comprobaciones previas (fecha y clave) con la misma lógica que la ficha del albarán
        if ($cabecera) {
            $seg = Seguimiento::de($cabecera, null, $codigo);
            if (! $seg->url) {
                return $base + $this->sinEnvio($seg->motivo);
            }
        } elseif (! $this->dachser->configurado()) {
            return $base + $this->sinEnvio('Falta configurar la clave de la API de Dachser.');
        }

        $envio = $this->dachser->historial($codigo);
        if (! empty($envio->error)) {
            return $base + $this->sinEnvio($envio->error, $this->urlPublica($codigo));
        }

        $historial = array_map(fn ($e) => [
            'codigo' => $e->codigo, 'texto' => $e->texto, 'tipo' => $e->color, 'fecha' => $e->fecha, 'notas' => $e->notas,
        ], $envio->estados);

        return array_merge($base, [
            'expedicion'      => $envio->expedicion ?: $base['expedicion'],
            'encontrado'      => true,
            'url_seguimiento' => $this->urlPublica($codigo),
            'mensaje'         => null,
            'estado'          => $historial[0] ?? null,
            'entregado'       => ($historial[0]['codigo'] ?? '') === 'Z',
            'envio'           => [
                'fecha_envio'  => $envio->fechaEnvio,
                'peso'         => $envio->peso,
                'referencia'   => $envio->referencia,
                'sscc'         => $envio->sscc,
                'remitente'    => (array) $envio->remitente,
                'destinatario' => (array) $envio->destino,
            ],
            'historial'       => $historial,
        ]);
    }

    /**
     * Enlace público a la página de seguimiento (sin iniciar sesión), con caducidad:
     * /seguimiento/{albaran}?expires=…&firma=…, con la misma firma que la web antigua
     * (api_dachser.php): HMAC-SHA256 de "albaran|expires" con crm.dachser.clave_firma.
     * Ni la firma ni expires vienen de Dachser; a Dachser solo se le pasa el albarán y la X-Api-Key.
     */
    public function urlPublica(string $codigo): string
    {
        $expires = now()->addDays((int) config('crm.dachser.dias_enlace', 30))->getTimestamp();

        $parametros = ['albaran' => $codigo, 'expires' => $expires, 'firma' => self::firma($codigo, $expires)];

        // Dominio público propio (p. ej. https://seguimiento.ps-pool.com) para no enseñar /V2/public
        if ($base = rtrim((string) config('crm.dachser.url_publica'), '/')) {
            return $base . route('seguimiento.publico', $parametros, false);
        }

        return route('seguimiento.publico', $parametros);
    }

    public static function firma(string $codigo, int $expires): string
    {
        $clave = (string) (config('crm.dachser.clave_firma') ?: config('app.key'));

        return hash_hmac('sha256', $codigo . '|' . $expires, $clave);
    }

    /** null si la firma es buena y vigente; si no, el motivo para el cliente. */
    public static function errorFirma(string $codigo, $expires, $firma): ?string
    {
        $expires = (int) $expires;
        if ($expires <= 0 || ! is_string($firma) || ! hash_equals(self::firma($codigo, $expires), strtolower($firma))) {
            return 'Enlace de seguimiento no válido.';
        }

        return $expires < time() ? 'El enlace de seguimiento ha caducado. Pide uno nuevo a PS Pool.' : null;
    }

    private function sinEnvio(?string $mensaje, ?string $url = null): array
    {
        return ['encontrado' => false, 'url_seguimiento' => $url, 'mensaje' => $mensaje, 'estado' => null, 'entregado' => null, 'envio' => null, 'historial' => []];
    }

    private function transportista(string $agencia): string
    {
        foreach (array_keys((array) config('crm.seguimiento_agencias', [])) as $nombre) {
            if ($agencia !== '' && stripos($agencia, (string) $nombre) !== false) {
                return strtolower((string) $nombre);
            }
        }

        return 'otro';
    }
}
