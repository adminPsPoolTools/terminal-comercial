<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Seguimiento de envíos de Dachser (antes Azkar) con su API:
 *   GET https://api-gateway.dachser.com/rest/v2/shipmenthistory?tracking-number={albarán}
 *   cabecera X-Api-Key (CRM_DACHSER_API_KEY en .env).
 * El número de seguimiento es el código del albarán, como en la web antigua
 * (seguimiento de Dachser de comercial.ps-pool.com). Solo hay datos de envíos desde 2026.
 */
class DachserService
{
    /** Estados de Dachser (event.code) → texto y color, como la web antigua. */
    public const ESTADOS = [
        'Z' => ['Entregado', 'green'],
        'R' => ['En reparto', 'yellow'],
        'E' => ['En tránsito', 'blue'],
        'A' => ['Salida de plataforma', 'blue'],
        'B' => ['Incidencia', 'red'],
        'C' => ['Recogido', 'blue'],
    ];

    public function configurado(): bool
    {
        return (string) config('crm.dachser.api_key') !== '';
    }

    /**
     * Historial de un envío, normalizado para la vista, o un objeto con ->error.
     * Se guarda 10 minutos en caché (y 2 si no hay datos) para no repetir la consulta.
     */
    public function historial(string $albaran): object
    {
        if (! $this->configurado()) {
            return (object) ['error' => 'Falta configurar la clave de la API de Dachser (CRM_DACHSER_API_KEY).'];
        }

        $clave = 'dachser:' . $albaran;
        if ($guardado = Cache::get($clave)) {
            return $guardado;
        }

        $res = $this->consultar($albaran);
        Cache::put($clave, $res, now()->addMinutes(isset($res->error) ? 2 : 10));

        return $res;
    }

    private function consultar(string $albaran): object
    {
        $ch = curl_init((string) config('crm.dachser.api_url') . rawurlencode($albaran));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['X-Api-Key: ' . config('crm.dachser.api_key'), 'Accept: application/json'],
        ]);
        $cuerpo = curl_exec($ch);
        $errorCurl = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($errorCurl !== '' || $cuerpo === false) {
            Log::warning('Dachser: error de conexión', ['albaran' => $albaran, 'error' => $errorCurl]);
            return (object) ['error' => 'No se ha podido consultar Dachser en este momento. Inténtalo más tarde.'];
        }
        if ($http === 404 || $http === 422) {
            return (object) ['error' => 'Dachser no tiene este envío: la expedición no se ha generado todavía o es anterior a 2026.'];
        }
        if ($http !== 200) {
            Log::warning('Dachser: respuesta inesperada', ['albaran' => $albaran, 'http' => $http, 'cuerpo' => mb_substr((string) $cuerpo, 0, 300)]);
            return (object) ['error' => "Dachser ha respondido con un error ({$http}). Inténtalo más tarde."];
        }

        $envio = json_decode((string) $cuerpo, true)['shipments'][0] ?? null;
        if (! $envio) {
            return (object) ['error' => 'Dachser no tiene información de seguimiento para este envío.'];
        }

        $estados = array_map(fn ($e) => $this->estado($e), (array) ($envio['status'] ?? []));
        $referencia = '';
        foreach ((array) ($envio['references'] ?? []) as $ref) {
            if (($ref['code'] ?? '') == '100') {
                $referencia = (string) ($ref['value'] ?? '');
                break;
            }
        }
        $peso = trim(($envio['shipmentWeight']['weight'] ?? '') . ' ' . ($envio['shipmentWeight']['unit'] ?? ''));

        return (object) [
            'expedicion' => (string) ($envio['id'] ?? ''),
            'fechaEnvio' => $this->fecha($envio['shipmentDate'] ?? null, false),
            'peso'       => $peso,
            'referencia' => $referencia,
            'sscc'       => (string) ($envio['ssccs'][0] ?? ''),
            'remitente'  => $this->direccion($envio['consignor'] ?? []),
            'destino'    => $this->direccion($envio['consignee'] ?? []),
            'actual'     => $estados[0] ?? null,   // Dachser devuelve el más reciente primero
            'estados'    => $estados,
        ];
    }

    private function estado(array $e): object
    {
        $codigo = strtoupper((string) ($e['event']['code'] ?? ''));
        $desc = trim((string) ($e['event']['description'] ?? ''));
        [$texto, $color] = self::ESTADOS[$codigo] ?? [$desc !== '' ? mb_strtoupper(mb_substr($desc, 0, 1)) . mb_substr($desc, 1) : 'Estado actualizado', 'gray'];

        return (object) [
            'codigo' => $codigo,
            'texto'  => $texto,
            'color'  => $color,
            'fecha'  => $this->fecha($e['statusDate'] ?? null),
            'notas'  => implode(' · ', array_filter(array_map('strval', (array) ($e['texts'] ?? [])))),
        ];
    }

    private function direccion(array $p): object
    {
        $a = $p['addressInformation'] ?? [];

        return (object) [
            'nombre'    => (string) ($p['names'][0] ?? ''),
            'calle'     => implode(', ', (array) ($a['streets'] ?? [])),
            'poblacion' => trim(($a['postalCode'] ?? '') . ' ' . ($a['city'] ?? '')),
        ];
    }

    private function fecha(?string $f, bool $hora = true): string
    {
        $ts = $f ? strtotime($f) : false;

        return $ts ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', $ts) : (string) $f;
    }
}
