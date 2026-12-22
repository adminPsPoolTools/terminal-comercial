<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ApiService
{
    /** Código de excepción: no se pudo conectar con el host (DNS, rechazado, timeout de conexión). */
    protected const ERR_CONNECT = 1001;

    /** Código de excepción: conectó pero la respuesta no llegó a tiempo. */
    protected const ERR_TIMEOUT = 1002;

    /**
     * Hosts sin conexión detectados durante la petición HTTP actual
     * (estático: se comparte entre instancias y se reinicia en cada petición PHP).
     * Evita esperar el timeout de conexión en cada llamada de una misma página.
     */
    protected static array $unreachableHosts = [];

    protected array $apiBaseUrls;
    protected array $rhBaseUrls;
    protected int $timeout;
    protected int $connectTimeout;
    protected bool $verifySsl;
    protected string $payloadFormat;
    protected string $transport;
    protected string $userAgent;
    protected bool $forceIpv4;
    protected bool $readFallbackPost;

    public function __construct()
    {
        $this->apiBaseUrls = $this->resolveBaseUrls('api_url', 'api_fallback_urls');
        $this->rhBaseUrls = $this->resolveBaseUrls('ws_rh', 'ws_rh_fallback_urls');
        $this->timeout = (int) config('crm.api_timeout', 30);
        $this->connectTimeout = (int) config('crm.api_connect_timeout', 10);
        $this->verifySsl = (bool) config('crm.api_verify_ssl', true);
        $this->payloadFormat = (string) config('crm.api_payload_format', 'form');
        $this->transport = (string) config('crm.api_transport', 'auto');
        $this->userAgent = (string) config('crm.api_user_agent', 'CRM Comercial Ps-pool');
        $this->forceIpv4 = (bool) config('crm.api_force_ipv4', false);
        $this->readFallbackPost = (bool) config('crm.api_read_fallback_post', true);
    }

    public function get(string $endpoint, array $params = []): mixed
    {
        return $this->request('GET', $this->makeApiUrl($endpoint), $params);
    }

    public function post(string $endpoint, array $data = []): mixed
    {
        return $this->request('POST', $this->makeApiUrl($endpoint), $data);
    }

    public function put(string $endpoint, array $data = []): mixed
    {
        return $this->request('PUT', $this->makeApiUrl($endpoint), $data);
    }

    public function delete(string $endpoint, array $params = []): bool
    {
        return $this->requestSuccessful('DELETE', $this->makeApiUrl($endpoint), $params);
    }

    public function getArray(string $endpoint, array $params = []): array
    {
        return $this->normalizeList($this->get($endpoint, $params));
    }

    public function loginVendedor(string $comercial): ?object
    {
        return $this->getItem('loginVendedores', ['comercial' => $comercial]);
    }

    public function loginEmpleado(string $comercial): ?object
    {
        return $this->loginEmpleadoConEstado($comercial)[1];
    }

    /**
     * Login de empleado (BD de RRHH) distinguiendo «la API no responde» de «no existe»:
     * [conectado, empleado|null]. El empleado trae NOMBRE y PASSWORD.
     */
    public function loginEmpleadoConEstado(string $empleado): array
    {
        $r = $this->performRequest('GET', $this->makeApiUrl('loginEmpleados'), ['comercial' => $empleado], true, 'ApiService::loginEmpleado');

        return [$r['ok'], $r['ok'] ? $this->normalizeItem($r['decoded']) : null];
    }

    public function contarAlarmas(int $comercial, string $tipo): int
    {
        $row = $this->getItem('contarAlarmasRecordatorios', [
            'comercial' => $comercial,
            'tipo' => $tipo,
        ]);

        return (int) ($row->N_REG ?? 0);
    }

    public function buscarAgendas(array $filtros): array
    {
        return $this->getArray('buscarAgendas', $filtros);
    }

    // ── Detalle de agenda (antes mantenimientos/M_agenda.php) ───────────────

    /** SELECT * FROM AGENDA: CODIGO, FECHA, HORA, TITULO, DESCRIPCION, AGENDA_COMENTARIO_INTERNO, USUARIO, USUARIO_ORIGEN, ESTADO, EXPEDIENTE, CARACTER, ... */
    public function obtenerAgenda(string $codigo): ?object
    {
        return $this->getItem('obtenerAgendaPorCodigo', ['codigo' => $codigo]);
    }

    /** Historial de cambios de estado (ESTADOS_REGISTRO_AGENDA), más reciente primero. */
    public function obtenerHistorialEstadosAgenda(string $codigo): array
    {
        return $this->getArray('obtenerEstadosDetalleAgenda', ['agenda' => $codigo]);
    }

    /** Catálogo ESTADOS_AGENDA (CODIGO, DESCRIPCION, REALIZAR_POR_USUARIO). */
    public function obtenerEstadosAgenda(): array
    {
        return $this->getArray('obtenerEstadosAgenda');
    }

    /** Estados seleccionables al cambiar el estado (ESTADOS_EXPEDIENTES con su ESTADO_AGENDA_ASOCIADO). */
    public function obtenerEstadosCambioAgenda(int $comercial): array
    {
        return $this->getArray('obtenerEstadosSeccionAgendasEstados', ['comercial' => $comercial]);
    }

    /** Catálogo CARACTER_AGENDA (urgencia). */
    public function obtenerCaracteresAgenda(): array
    {
        return $this->getArray('obtenerCaracterAgenda');
    }

    /** Inserta una línea en el historial de estados de la agenda. */
    public function registrarEstadoAgenda(array $datos): bool
    {
        return $this->requestSuccessful('POST', $this->makeApiUrl('actualizarCrearEstadoRegistro'), $datos);
    }

    /** Actualiza ESTADO, USUARIO y alarmas de la agenda (PUT actualizarEstadoAgenda). */
    public function actualizarEstadoAgenda(array $datos): bool
    {
        return $this->requestSuccessful('PUT', $this->makeApiUrl('actualizarEstadoAgenda'), $datos);
    }

    // ── Informe de expediente (antes informe_expediente.php) ────────────────

    public function obtenerExpediente(string $codigo): ?object
    {
        return $this->getItem('obtenerExpediente', ['expediente' => $codigo]);
    }

    public function obtenerContactosExpediente(string $codigo): array
    {
        return $this->getArray('obtenerContactosExpediente', ['expediente' => $codigo]);
    }

    public function obtenerClientesExpediente(string $codigo): array
    {
        return $this->getArray('obtenerClientePorExpediente', ['expediente' => $codigo]);
    }

    /** Agendas del expediente (la API solo devuelve las posteriores a 2024-01-01). */
    public function obtenerAgendasExpediente(string $codigo): array
    {
        return $this->getArray('obtenerAgenda', ['expediente' => $codigo]);
    }

    public function obtenerPresupuestosExpediente(string $codigo): array
    {
        return $this->getArray('obtenerPresupuestosExpediente', ['expediente' => $codigo]);
    }

    public function obtenerPedidosExpediente(string $codigo): array
    {
        return $this->getArray('obtenerPedidosExpediente', ['expediente' => $codigo]);
    }

    public function obtenerVisitasExpediente(string $codigo): array
    {
        return $this->getArray('obtenerVisitasPorExpediente', ['expediente' => $codigo]);
    }

    public function obtenerEstadosExpediente(): array
    {
        return $this->getArray('obtenerEstadosExpediente');
    }

    public function obtenerUsuariosVendedores(): array
    {
        return $this->getArray('obtenerUsuariosVendedores');
    }

    public function obtenerPresupuestos(array $filtros): array
    {
        return $this->getArray('obtenerPresupuestosFichaCliente', $filtros);
    }

    public function obtenerEstadosPresupuesto(): array
    {
        return $this->getArray('obtenerSelectEstadosPresupuesto');
    }

    public function buscarExpedientes(array $filtros): array
    {
        return $this->getArray('buscarExpedientes', $filtros);
    }

    /** $refrescar: ignora lo guardado y vuelve a preguntar a la API. */
    public function obtenerGastos(array $filtros, bool $refrescar = false): array
    {
        // La API copia las fotos de cada gasto desde la carpeta compartida antes de responder (muy
        // lento, ver docs/api-gastos-lento.md): se guarda 5 min y se descarta al guardar un gasto.
        // pagado: la API solo acepta 'S' (pagado / con documento) o 'N' (no pagado). «Todos» (null) se
        // pide en dos veces, S y N, y se juntan. Cada gasto llega en una sola, así que no carga más.
        $this->falloGastos = null;
        $clave = 'gastos:' . Cache::get('gastos_version', 0) . ':' . md5(json_encode($filtros));
        $gastos = $this->recordado($clave, 300,
            function () use ($filtros) {
                $gastos = [];
                $valores = in_array($filtros['pagado'] ?? null, ['S', 'N'], true) ? [$filtros['pagado']] : ['S', 'N'];
                foreach ($valores as $valor) {
                    [$filas, $motivo] = $this->listaConMotivo('buscarGastos', ['pagado' => $valor] + $filtros);
                    if ($motivo !== null) {
                        $this->falloGastos = trim(($this->falloGastos ?? '') . " Gastos con pagado={$valor}: {$motivo}");
                    }
                    foreach ($filas ?? [] as $g) {
                        $gastos[(string) ($g->CODIGO ?? count($gastos))] = $g;   // sin repetir
                    }
                }
                krsort($gastos, SORT_NUMERIC);   // como la API: ORDER BY CODIGO DESC

                return array_values($gastos);
            }, $refrescar);
        if ($this->falloGastos) {
            Cache::forget('api:' . $clave);   // si ha fallado una parte, no se guarda incompleto
        }

        return $gastos;
    }

    /** Un gasto (SELECT * FROM HGASTOS) con sus imágenes en ->imagenes (URLs públicas). */
    public function obtenerGasto(string $codigo): ?object
    {
        $gasto = $this->getItem('obtenerDetalleGasto', ['gasto' => $codigo]);

        if ($gasto) {
            $gasto->imagenes = array_values(array_map(
                fn ($img) => $this->urlArchivo((string) $img, "gastos/{$codigo}"),
                array_filter((array) ($gasto->imagenes ?? []))
            ));
        }

        return $gasto;
    }

    /**
     * URL del terminal (/archivos/{modulo}/{codigo}/{archivo}) para mostrar un archivo subido con
     * subirArchivo(). Acepta la URL que devuelve la API (http://…/storage/gastos/93266/x.jpg),
     * una ruta relativa (gastos/93266/x.jpg) o solo el nombre del archivo junto con su carpeta.
     */
    public function urlArchivo(string $archivo, string $carpeta): string
    {
        [$modulo, $codigo] = array_pad(explode('/', trim($carpeta, '/')), 2, '');
        $nombre = basename(rawurldecode(parse_url($archivo, PHP_URL_PATH) ?: $archivo));

        return route('archivos.ver', ['modulo' => $modulo, 'codigo' => $codigo, 'archivo' => $nombre]);
    }

    /**
     * Archivos de una carpeta ("gastos/93266"). La API los copia antes desde la carpeta
     * compartida de Gesplanet a su storage, así que esta llamada también los deja listos
     * para obtenerArchivo(). Devuelve rutas relativas (gastos/93266/x.jpg).
     */
    public function obtenerArchivos(string $ruta): array
    {
        $res = $this->get('obtenerArchivos', ['ruta' => $ruta]);
        $lista = is_object($res) ? ($res->archivos ?? []) : (is_array($res) ? ($res['archivos'] ?? $res) : []);

        return array_values(array_map('strval', array_filter((array) $lista, 'is_scalar')));
    }

    /**
     * Todos los archivos de una carpeta ("gastos/93266") listos para la vista:
     * [{nombre, url, extension, esImagen}]. $conocidos: nombres/URLs ya sabidos (p. ej. las
     * imágenes que devuelve el detalle del gasto) por si el listado de la API llega vacío.
     */
    public function archivosDe(string $carpeta, array $conocidos = []): array
    {
        $nombres = array_map(
            fn ($a) => basename(rawurldecode(parse_url((string) $a, PHP_URL_PATH) ?: (string) $a)),
            array_merge($this->obtenerArchivos($carpeta), $conocidos)
        );

        $archivos = [];
        foreach (array_unique(array_filter($nombres)) as $nombre) {
            if (! preg_match('/^[A-Za-z0-9._-]+$/', $nombre) || str_starts_with($nombre, '.')) {
                continue;   // la ruta /archivos no los serviría
            }
            $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            $archivos[] = (object) [
                'nombre'    => $nombre,
                'url'       => $this->urlArchivo($nombre, $carpeta),
                'extension' => $ext,
                'esImagen'  => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true),
            ];
        }
        usort($archivos, fn ($a, $b) => strcmp($a->nombre, $b->nombre));

        return $archivos;
    }

    /** Contenido binario de un archivo (API obtenerArchivo, devuelve base64) o null si no existe. */
    public function obtenerArchivo(string $ruta, string $archivo): ?string
    {
        $res = $this->toObject($this->get('obtenerArchivo', ['ruta' => $ruta, 'archivo' => $archivo]));
        $datos = isset($res->archivo) ? base64_decode((string) $res->archivo, true) : false;

        return $datos === false || $datos === '' ? null : $datos;
    }

    /**
     * Crea (codigo 0) o actualiza un gasto (POST actualizarOCrearGasto, UPDATE OR INSERT en HGASTOS).
     * Campos: codigo, gasto, mediocobro, fecha (aaaa-mm-dd), comentario, importe, vendedor, pagado (S/N).
     * Devuelve el código del gasto o null si falla.
     */
    public function guardarGasto(array $datos): ?string
    {
        $res = $this->toObject($this->request('POST', $this->makeApiUrl('actualizarOCrearGasto'), $datos));

        return isset($res->codigo) ? (string) $res->codigo : null;
    }

    /**
     * Sube un archivo a la carpeta de la API (POST subirArchivo, multipart: archivo + ruta),
     * p. ej. el ticket de un gasto en "gastos/{codigo}". La API responde con una redirección.
     */
    public function subirArchivo(string $ruta, string $rutaLocal, string $nombre, string $mime = 'application/octet-stream'): bool
    {
        foreach ($this->candidateUrls($this->makeApiUrl('subirArchivo')) as $url) {
            if (isset(self::$unreachableHosts[$this->hostKey($url)])) {
                continue;
            }
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => ['ruta' => $ruta, 'archivo' => new \CURLFile($rutaLocal, $mime, $nombre)],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,   // la API responde redirect()->back()
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_TIMEOUT => max($this->timeout, 60),
                CURLOPT_USERAGENT => $this->userAgent,
                CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
                CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            ]);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($body !== false && $status >= 200 && $status < 400) {
                return true;
            }
            Log::warning('ApiService::subirArchivo falló', ['url' => $url, 'status' => $status, 'error' => $error, 'ruta' => $ruta]);
        }

        return false;
    }

    /** Tras guardar un gasto o su ticket: los listados guardados dejan de valer. */
    public function olvidarGastos(): void
    {
        Cache::forever('gastos_version', (string) microtime(true));
    }

    /** Guarda en caché una lista de la API. Las vacías no se guardan: pueden ser un fallo de conexión. */
    protected function recordado(string $clave, int $segundos, callable $pedir, bool $refrescar = false): array
    {
        $clave = 'api:' . $clave;
        if (! $refrescar && is_array($guardado = Cache::get($clave))) {
            return $guardado;
        }
        $lista = $pedir();
        if ($lista) {
            Cache::put($clave, $lista, $segundos);
        } else {
            Cache::forget($clave);
        }

        return $lista;
    }

    public function obtenerTiposGasto(): array
    {
        return $this->recordado('tipos_gasto', 43200, fn () => $this->getArray('obtenerTiposGasto'));
    }

    public function obtenerMediosCobro(): array
    {
        return $this->recordado('medios_cobro', 43200, fn () => $this->getArray('obtenerTiposMediosCobro'));
    }

    public function buscarPedidos(array $filtros): array
    {
        return $this->getArray('obtenerPedidosFichaCliente', $filtros);
    }

    public function obtenerEstadosPedido(): array
    {
        return $this->getArray('obtenerSelectEstadosPedido');
    }

    public function buscarClientes(array $filtros): array
    {
        return $this->getArray('obtenerListadoClientes', $filtros);
    }

    /** CIF sin espacios, guiones ni puntos, en mayúsculas y sin el prefijo de país «ES». */
    public static function normalizarCif(?string $cif): string
    {
        $cif = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $cif));

        return strlen($cif) > 9 && str_starts_with($cif, 'ES') ? substr($cif, 2) : $cif;
    }

    /**
     * Clientes (de cualquier comercial) que ya tienen este CIF: [['codigo' => …, 'nombre' => …], …].
     * Devuelve null si no se ha podido comprobar (API caída o con error).
     */
    public function clientesConCif(string $cif): ?array
    {
        $buscado = self::normalizarCif($cif);
        if (strlen($buscado) < 5) {
            return [];
        }

        // filtrarPorNombre busca con LIKE en CLIENTES.CIF: se busca por la parte numérica para encontrar
        // también los guardados con letra separada o prefijo («B-12345678», «ES B12345678») y se compara
        // después normalizado.
        preg_match_all('/\d+/', $buscado, $m);
        usort($m[0], fn ($a, $b) => strlen($b) <=> strlen($a));
        $filtro = strlen($m[0][0] ?? '') >= 5 ? $m[0][0] : $buscado;

        $r = $this->performRequest('GET', $this->makeApiUrl('filtrarPorNombre'), ['comercial' => 0, 'filtro' => $filtro]);
        if (! $r['ok'] || $r['decoded'] === null) {
            return null;
        }

        $iguales = [];
        foreach ($this->normalizeList($r['decoded']) as $c) {
            $c = (array) $c;
            if (self::normalizarCif($c['CIF'] ?? $c['cif'] ?? '') === $buscado) {
                $codigo = preg_replace('/\.0+$/', '', trim((string) ($c['CODIGO'] ?? $c['codigo'] ?? '')));
                $iguales[$codigo] = ['codigo' => $codigo, 'nombre' => trim((string) ($c['DESCRIPCION'] ?? $c['descripcion'] ?? ''))];
            }
        }

        return array_values($iguales);
    }

    /** Todos los clientes del comercial (el listado de Clientes sin filtros), guardado 10 min: buscador de «Nueva solicitud» y «Nueva visita». */
    public function clientesDelComercial(int $comercial): array
    {
        return $this->recordado("clientes:{$comercial}", 600, fn () => $this->buscarClientes([
            'nombre_cliente' => '', 'categoria_cliente' => '', 'provincia' => '', 'poblacion' => '',
            'comercial' => $comercial, 'fecha_desde_clientes' => '', 'fecha_alta' => '', 'fecha_visitado' => '',
        ]));
    }

    public function obtenerCliente(string $codigo): ?object
    {
        return $this->getItem('obtenerDetalleFichaCliente', ['cliente' => $codigo]);
    }

    public function obtenerCategorias(): array
    {
        return $this->getArray('obtenerCategoriasCliente');
    }

    public function obtenerTipos(): array
    {
        return $this->getArray('obtenerTiposCliente');
    }

    public function buscarArticulos(array $filtros): array
    {
        return $this->getArray('buscarArticulos', $filtros);
    }

    /**
     * Detalle de un artículo en el proyecto 1 (obtenerDetalleArticulo): CODIGO, DESCRIPCION, PVP e
     * ->imagenes (URL de la API de la foto "articulos/{CODIGO}.ext", si existe).
     * Ojo: la API sincroniza la carpeta de imágenes de artículos en cada llamada; cachéalo.
     */
    public function obtenerDetalleArticulo(string $codigo): ?object
    {
        return $this->getItem('obtenerDetalleArticulo', ['articulo' => $codigo]);
    }

    /**
     * Disponibilidad de N unidades en el proyecto 1 (procedimiento DISPONIBILIDAD_ARTICULO de Gesplanet):
     * DISPONIBILIDAD, PROVEEDOR, FECHA_REFERENCIA, MINIMO_DIAS_DISPONIBILIDAD,
     * FECHA_PROXIMA_DISPONIBILIDAD, STOCK_DISPONIBLE, NO_CONTROLAR_STOCK.
     */
    public function obtenerDisponibilidadArticulo(string $codigo, int|float $unidades): ?object
    {
        return $this->getItem('obtenerDisponibilidadArticulo', ['articulo' => $codigo, 'unidades' => $unidades]);
    }

    public function buscarIncidenciasSat(array $filtros): array
    {
        return $this->getArray('buscarIncidencias', $filtros);
    }

    public function obtenerContactosCliente(string $codigo, int $comercial): array
    {
        return $this->getArray('obtenerContactosFichaCliente', ['cliente' => $codigo, 'comercial' => $comercial]);
    }

    public function obtenerDireccionesCliente(string $codigo): array
    {
        return $this->getArray('obtenerDireccionesCliente', ['cliente' => $codigo]);
    }

    public function obtenerVisitasCliente(string $codigo, int $comercial): array
    {
        return $this->getArray('obtenerVisitasFichaCliente', ['cliente' => $codigo, 'comercial' => $comercial]);
    }

    public function obtenerIncidenciasCliente(string $codigo): array
    {
        return $this->getArray('obtenerIncidenciasPorCliente', ['cliente' => $codigo]);
    }

    public function obtenerSolicitudesPresupuestoCliente(string $codigo, string $filtro = ''): array
    {
        return $this->getArray('obtenerSolicitudesPresupuestosFichaCliente', ['cliente' => $codigo, 'filtro' => $filtro]);
    }

    public function obtenerVentasSgfa(string $fechaDesde, string $codigo): array
    {
        return $this->getArray('obtenerVentasSgfa', ['fecha_desde' => $fechaDesde, 'cliente' => $codigo, 'proyecto' => config('crm.proyecto', 1)]);
    }

    public function obtenerArticulosVendidos(string $fechaDesde, string $codigo): array
    {
        return $this->getArray('obtenerArticulosVendidos', ['fecha_desde' => $fechaDesde, 'cliente' => $codigo, 'proyecto' => config('crm.proyecto', 1)]);
    }

    public function obtenerLlamadasCliente(string $codigo): array
    {
        return $this->getArray('obtenerLlamadasFichaClientes', ['cliente' => $codigo]);
    }

    public function obtenerAlbaranesCliente(string $fechaDesde, int $comercial, string $codigo): array
    {
        return $this->getArray('obtenerAlbaranesFichaClientes', [
            'fecha_desde' => $fechaDesde,
            'comercial'   => $comercial,
            'cliente'     => $codigo,
            'titulo'      => '',
        ]);
    }

    public function obtenerHorariosCliente(string $codigo): array
    {
        return $this->getArray('obtenerHorariosCliente', ['cliente' => $codigo]);
    }

    // ── Temporadas (CLIENTES_TEMPORADAS) y sus horas (CLIENTES_HORARIO_TEMPORADA). Ver docs/api-horarios.md ──

    /** Horas de una temporada: DESDE_HORA, HASTA_HORA. */
    public function obtenerHorasTemporada(string $cliente, string $linea): array
    {
        return $this->getArray('obtenerHorasHorarioCliente', ['cliente' => $cliente, 'linea' => $linea]);
    }

    /**
     * Crea (sin línea) o modifica una temporada. Devuelve su línea, o null si la API falla.
     * La API corregida devuelve la línea; si no, se busca la última con esa descripción.
     */
    public function guardarTemporada(string $cliente, string $linea, string $descripcion, string $desde, string $hasta): ?string
    {
        $this->falloHorario = null;
        $r = $this->performRequest('POST', $this->makeApiUrl('crearActualizarHorarioCliente'), [
            'cliente' => $cliente, 'linea' => $linea, 'descripcion' => $descripcion, 'desde' => $desde, 'hasta' => $hasta,
        ]);
        if (! $r['ok']) {
            $this->falloHorario = $this->motivoFallo($r, 'crearActualizarHorarioCliente');
            return null;
        }
        $res = $r['decoded'];
        $devuelta = is_array($res) ? ($res['linea'] ?? null) : ($res->linea ?? null);
        if ($linea !== '' || ! empty($devuelta)) {
            return (string) ($linea !== '' ? $linea : $devuelta);
        }

        $lineas = collect($this->obtenerHorariosCliente($cliente))
            ->filter(fn ($t) => trim((string) ($t->DESCRIPCION ?? '')) === $descripcion)
            ->map(fn ($t) => (int) ($t->LINEA ?? 0));

        return $lineas->isEmpty() ? null : (string) $lineas->max();
    }

    public function borrarTemporada(string $cliente, string $linea): bool
    {
        return $this->escribirHorario('borrarHorarioCliente', ['cliente' => $cliente, 'linea' => $linea]);
    }

    public function grabarHoraTemporada(string $cliente, string $linea, string $desde, string $hasta): bool
    {
        return $this->escribirHorario('grabarHorasHorarioCliente', [
            'cliente' => $cliente, 'linea' => $linea, 'desde' => $desde, 'hasta' => $hasta,
        ]);
    }

    /** Motivo del último fallo al guardar temporadas u horas (null si fue bien). */
    public ?string $falloHorario = null;

    /** Motivo del último fallo de buscarGastos (null si fue bien), para mostrarlo en el listado. */
    public ?string $falloGastos = null;

    private function escribirHorario(string $endpoint, array $datos): bool
    {
        $r = $this->performRequest('POST', $this->makeApiUrl($endpoint), $datos);

        // Si la ruta de la API está definida con otro método (p. ej. Route::delete), se repite con ese
        if (! $r['ok'] && $r['status'] === 405
            && preg_match('/Supported methods:\s*(GET|PUT|PATCH|DELETE)/i', (string) $r['body'], $m)) {
            $url = $this->makeApiUrl($endpoint);
            $r = $this->performRequest(strtoupper($m[1]), $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($datos), $datos);
        }
        $this->falloHorario = $r['ok'] ? null : $this->motivoFallo($r, $endpoint);

        return $r['ok'];
    }

    /** $desde tal como lo devuelve la API (la API borra por CLIENTE, LINEA y DESDE_HORA). */
    public function borrarHoraTemporada(string $cliente, string $linea, string $desde): bool
    {
        return $this->escribirHorario('borrarHorasHorarioCliente', [
            'cliente' => $cliente, 'linea' => $linea, 'desde' => $desde,
        ]);
    }

    public function obtenerDetallePresupuesto(string $codigo): ?object
    {
        return $this->getItem('obtenerInformacionPresupuesto', ['presupuesto' => $codigo]);
    }

    public function obtenerLineasPresupuesto(string $codigo): array
    {
        return $this->getArray('obtenerArticulosPresupuesto', ['presupuesto' => $codigo]);
    }

    public function obtenerDetallePedido(string $codigo): ?object
    {
        return $this->getItem('obtenerInformacionInformePedido', ['proyecto' => config('crm.proyecto', 1), 'pedido' => $codigo]);
    }

    public function obtenerLineasPedido(string $codigo): array
    {
        return $this->getArray('obtenerLineasPedidoInforme', ['proyecto' => config('crm.proyecto', 1), 'pedido' => $codigo]);
    }

    public function obtenerDetalleAlbaran(string $codigo): ?object
    {
        return $this->getItem('obtenerInformacionAlbaran', ['proyecto' => config('crm.proyecto', 1), 'albaran' => $codigo]);
    }

    /**
     * CP de la dirección de entrega de un albarán (cabecera de obtenerInformacionAlbaran): la línea
     * LINEADIRECCIONENVIO de DIRECCIONESCLIENTES o, si no tiene, el CP del cliente.
     */
    public function cpEntregaAlbaran(?object $albaran): string
    {
        $linea   = (int) ($albaran->LINEADIRECCIONENVIO ?? 0);
        $cliente = trim((string) ($albaran->CODIGO_CLIENTE ?? ''));
        if ($linea > 0 && $cliente !== '') {
            $dir = $this->getItem('obtenerDireccionPorClienteYLinea', ['cliente' => $cliente, 'linea' => $linea]);
            if (! empty($dir->CP)) {
                return trim((string) $dir->CP);
            }
        }

        return trim((string) ($albaran->CP_CLIENTE ?? ''));
    }

    /** Códigos de albarán (TIQUET) servidos de un pedido (API obtenerLineasTiquetPorPedido). */
    public function obtenerAlbaranesDePedido(string $pedido): array
    {
        $codigos = array_map(fn ($r) => trim((string) ($r->TIQUET ?? '')), $this->getArray('obtenerLineasTiquetPorPedido', ['pedido' => $pedido]));

        return array_values(array_unique(array_filter($codigos, fn ($c) => $c !== '' && $c !== '0')));
    }

    public function obtenerLineasAlbaran(string $codigo): array
    {
        return $this->getArray('obtenerArticulosAlbaran', ['albaran' => $codigo]);
    }

    public function obtenerMotivosVisitas(): array
    {
        return $this->getArray('obtenerMotivosVisitas');
    }

    public function obtenerListaAccionesVisitas(): array
    {
        return $this->getArray('obtenerAccionesVisitas');
    }

    public function obtenerListaAsuntosVisitas(): array
    {
        return $this->getArray('obtenerAsuntosAccionesVisitas');
    }

    public function obtenerNuevoCodigoVisita(): ?object
    {
        return $this->getItem('obtenerNuevoCodigoVisita');
    }

    public function crearVisitaComercial(array $datos): ?object
    {
        return $this->normalizeItem($this->post('crearVisitaComercial', $datos));
    }

    /**
     * La API borra las acciones de la visita y graba las que lleguen; recorre "acciones" con foreach, así
     * que va como array (acciones[]=1&acciones[]=2). Sin ninguna se manda [''] (la API se salta las vacías)
     * para que quede sin acciones.
     */
    public function asignarAccionesVisita(string $codigo, array $acciones): bool
    {
        $acciones = array_values(array_filter(array_map('strval', $acciones), fn ($a) => trim($a) !== ''));

        return $this->requestSuccessful('POST', $this->makeApiUrl('asignarAccionesVisita'), [
            'codigo'   => $codigo,
            'acciones' => $acciones ?: [''],
        ]);
    }

    /**
     * La API recorre "asuntos" con foreach y espera cada elemento como "CODIGO-TIPO"
     * (TIPO = SECCION | GRUPO | ASUNTO). Los asuntos de VISITASCOMERCIALES_ASUNTOS van como "CODIGO-ASUNTO".
     * La API no devuelve cuerpo, por eso se comprueba solo el estado HTTP.
     */
    public function asignarAsuntosVisita(string $codigo, array $asuntos): bool
    {
        $asuntos = array_map(
            fn ($a) => str_contains($a, '-') ? $a : $a . '-ASUNTO',
            array_values(array_filter(array_map('strval', $asuntos), fn ($a) => trim($a) !== ''))
        );

        return $this->requestSuccessful('POST', $this->makeApiUrl('asignarAsuntosVisita'), [
            'codigo'  => $codigo,
            'asuntos' => $asuntos ?: [''],   // sin ninguno: la API borra los anteriores y no graba nada
        ]);
    }

    /**
     * Modifica una visita (actualizarVisitaComercial). La API solo cambia comentario, tipo,
     * lineaDireccion, motivo, comentario_motivo, contacto y proyecto: la fecha, la hora y el cliente no.
     */
    public function actualizarVisitaComercial(array $datos): bool
    {
        return $this->requestSuccessful('POST', $this->makeApiUrl('actualizarVisitaComercial'), $datos);
    }

    public function obtenerDetalleVisita(string $codigo): ?object
    {
        return $this->getItem('obtenerDetalleVisita', ['codigo' => $codigo]);
    }

    public function obtenerAccionesVisita(string $codigo): array
    {
        return $this->getArray('obtenerAccionesVisitaPorCodigo', ['codigo' => $codigo]);
    }

    public function obtenerAsuntosVisita(string $codigo): array
    {
        return $this->getArray('obtenerAsuntosVisitaPorCodigo', ['codigo' => $codigo]);
    }

    /**
     * Solicitudes de presupuesto por comercial que las dio de alta (0 = todos) y fechas, con los datos
     * de su presupuesto si lo tienen (buscarSolicitudesPresupuesto, ver docs/api-solicitudes.md).
     * Devuelve [filas, null] o, si la API falla, [null, motivo para mostrar en pantalla].
     */
    public function buscarSolicitudesPresupuesto(array $filtros): array
    {
        return $this->listaConMotivo('buscarSolicitudesPresupuesto', $filtros);
    }

    /**
     * Visitas comerciales por comercial (0 = todos) y fechas (buscarVisitasComerciales, ver
     * docs/api-visitas.md). Devuelve [filas, null] o [null, motivo del fallo].
     */
    public function buscarVisitasComerciales(array $filtros): array
    {
        return $this->listaConMotivo('buscarVisitasComerciales', $filtros);
    }

    /** Motivos de visita (CODIGO, DESCRIPCION_MOTIVO), guardados 12 h. */
    public function motivosVisitasGuardados(): array
    {
        return $this->recordado('motivos-visitas', 43200, fn () => $this->obtenerMotivosVisitas());
    }

    /** Lista de un endpoint nuevo: [filas, null] o, si falla, [null, motivo para mostrar en pantalla]. */
    protected function listaConMotivo(string $endpoint, array $filtros): array
    {
        $r = $this->performRequest('GET', $this->makeApiUrl($endpoint), $filtros);
        if ($r['ok'] && $r['decoded'] !== null) {
            return [$this->normalizeList($r['decoded']), null];
        }

        return [null, $this->motivoFallo($r, $endpoint)];
    }

    /** Texto para el comercial con el motivo de un fallo de la API (ruta que falta, error SQL, sin conexión…). */
    protected function motivoFallo(array $r, string $endpoint): string
    {
        $estados = array_column($r['attempts'] ?? [], 'status');
        $cuerpo = json_decode((string) $r['body']);
        $mensaje = is_object($cuerpo) ? (string) ($cuerpo->message ?? '') : '';
        $mensaje = trim(preg_split('/\((?:SQL|Connection):/', $mensaje)[0]);   // sin la consulta entera

        return match (true) {
            in_array(404, $estados) || $r['status'] === 404 => "La API no tiene la ruta «{$endpoint}» (404).",
            $r['ok']            => 'La API ha contestado, pero sin datos válidos.',
            $r['status'] === 0  => 'No hay conexión con la API o ha tardado demasiado.',
            default             => "La API ha dado un error ({$r['status']})." . ($mensaje !== '' ? ' ' . mb_substr($mensaje, 0, 300) : ''),
        };
    }

    public function obtenerSiguienteCodigoSolicitud(): ?object
    {
        return $this->getItem('obtenerSiguienteCodigoSolicitudPresupuesto');
    }

    public function obtenerProyectosSolicitud(): array
    {
        return $this->getArray('obtenerOpcionesProyectoSolicitudPresupuesto');
    }

    public function obtenerCaracteresSolicitud(): array
    {
        return $this->getArray('obtenerOpcionesCaracterSolicitudPresupuesto');
    }

    public function obtenerCategoriasSolicitud(): array
    {
        return $this->getArray('obtenerOpcionesCategoriaSolicitudPresupuesto');
    }

    public function obtenerCorreosCliente(string $cliente): array
    {
        return $this->getArray('obtenerCorreosRelacionadosCliente', ['cliente' => $cliente]);
    }

    public function crearSolicitudPresupuesto(array $datos): ?object
    {
        return $this->normalizeItem($this->post('crearSolicitudPresupuesto', $datos));
    }

    /**
     * PUT actualizarSolicitudPresupuesto: UPDATE de todos los campos a la vez (fecha, hora,
     * texto_plantilla, caracter, categoria, correo, visitaComercial, proyecto, expediente), así
     * que hay que mandar también los que no cambian.
     */
    public function actualizarSolicitudPresupuesto(array $datos): bool
    {
        return $this->put('actualizarSolicitudPresupuesto', $datos) !== null;
    }

    public function obtenerDetalleSolicitud(string $codigo): ?object
    {
        return $this->getItem('obtenerSolicitudPresupuestoPorCodigo', ['codigo' => $codigo, 'visita_comercial' => '']);
    }

    public function crearCliente(array $datos): ?object
    {
        Cache::forget('api:clientes:' . (int) session('comercial_id'));   // que salga ya en el buscador de clientes (ClientesController::buscarJson)

        return $this->normalizeItem($this->post('crearActualizarCliente', $datos));
    }

    public function obtenerEstadoActualPresupuesto(string $codigo): ?object
    {
        return $this->getItem('cargarDetalleEstadoPresupuesto', ['codigo' => $codigo]);
    }

    public function actualizarPresupuesto(string $codigo, string $estado, string $comentario): bool
    {
        $result = $this->post('actualizarEstadoPresupuesto', [
            'presupuesto' => $codigo,
            'estado'      => $estado,
            'comentario'  => $comentario,
        ]);
        return $result !== null;
    }

    public function obtenerEstadosIncidencia(): array
    {
        return $this->getArray('obtenerSelectEstadoIncidencia');
    }

    /** Provincias y secciones para filtros: casi no cambian, se guardan 12 h. */
    public function provinciasRecordadas(): array
    {
        return $this->recordado('provincias', 43200, fn () => $this->obtenerProvincias());
    }

    /** SECCIONES no bloqueadas (CODIGO, DESCRIPCION). */
    public function obtenerSecciones(): array
    {
        return $this->recordado('secciones', 43200, fn () => $this->getArray('obtenerSecciones'));
    }

    /** GRUPOS no bloqueados de una sección (la API falla si no se manda sección). */
    public function obtenerGruposSeccion(string $seccion): array
    {
        return $this->recordado("grupos:{$seccion}", 43200, fn () => $this->getArray('obtenerGruposPorSeccion', ['seccion' => $seccion]));
    }

    public function obtenerProvincias(): array
    {
        return $this->getArray('obtenerProvincias');
    }

    public function obtenerPoblaciones(string $provincia): array
    {
        return $this->getArray('obtenerPoblaciones', ['provincia' => $provincia]);
    }

    public function obtenerVendedores(): array
    {
        return $this->getArray('obtenerVendedoresTerminalComercial');
    }

    public function listadoClientes(array $filtros): array
    {
        return $this->getArray('obtenerListadoClientes', $filtros);
    }

    /**
     * Listados de ListadosController de la API (obtenerVentasClientesProvincias,
     * obtenerRankingVentas, ...). Todos reciben fecha_desde, fecha_hasta y comercial.
     * Devuelve la respuesta sin normalizar porque algunos no son listas
     * (obtenerVentasProvincias devuelve [filas, detalle], obtenerControlVisitas un objeto).
     */
    public function listado(string $endpoint, array $filtros): mixed
    {
        return $this->get($endpoint, $filtros);
    }

    /**
     * Devuelve {mensual: [...], extra: {importeTotal, info: [...]}} o null si falla.
     * Requiere fecha_desde, fecha_hasta y comercial (rellena tablas temporales con un procedimiento).
     */
    public function listadoObjetivos(array $filtros): ?object
    {
        $res = $this->get('obtenerListadoObjetivos', $filtros);
        return is_object($res) ? $res : null;
    }

    public function getRH(string $path, array $params = []): mixed
    {
        return $this->request('GET', $this->makeRhUrl($path), $params, "ApiService::getRH [{$path}]");
    }

    // ── Recursos Humanos: fichaje (app Recursos_humanos_TC, igual que recursos_humanos.php antiguo) ──

    /**
     * Estado actual del fichaje del empleado: ENTRADA, SALIDA, PARADA o CONTINUA
     * ('' si nunca ha fichado; null si la app de RRHH no responde).
     */
    public function rrhhEstadoActual(int $empleado): ?string
    {
        $r = $this->performRequest('POST', $this->makeRhUrl('obtener_estado_actual.php'), ['USER' => $empleado], true, 'ApiService::rrhhEstadoActual');

        return $r['ok'] ? strtoupper(trim(is_scalar($r['decoded']) ? (string) $r['decoded'] : '')) : null;
    }

    /**
     * Fichajes de HOY del empleado (API obtenerEntradasSalidas, tabla ENTRADAS_SALIDAS_EMPLEADO):
     * ID, TIPO, PROYECTO, FECHA, HORA, COMENTARIO. null si la API no responde.
     */
    public function rrhhFichajesHoy(int $empleado): ?array
    {
        $r = $this->performRequest('GET', $this->makeApiUrl('obtenerEntradasSalidas'), ['comercial' => $empleado], true, 'ApiService::rrhhFichajesHoy');

        return $r['ok'] ? $this->normalizeList($r['decoded']) : null;
    }

    /**
     * Registra un fichaje (insertar_estado.php). Campos: USER, TERMINAL, FECHA, HORA ("NOW" = hora
     * del servidor de RRHH), COMENTARIO, LONGITUD, LATITUD, DIRECCION, TIPO.
     */
    public function rrhhFichar(array $datos): bool
    {
        return $this->requestSuccessful('POST', $this->makeRhUrl('insertar_estado.php'), $datos, 'ApiService::rrhhFichar');
    }

    public function getRHRaw(string $path, array $params = []): ?string
    {
        $result = $this->performRequest('GET', $this->makeRhUrl($path), $params, true, "ApiService::getRHRaw [{$path}]");

        return $result['ok'] ? $result['body'] : null;
    }

    public function probeEndpoint(string $endpoint, array $params = [], bool $rh = false, string $method = 'GET'): array
    {
        $url = $rh ? $this->makeRhUrl($endpoint) : $this->makeApiUrl($endpoint);
        $result = $this->performRequest(strtoupper($method), $url, $params, false);

        return [
            'ok' => $result['ok'],
            'final_method' => $result['method'],
            'final_url' => $result['url'],
            'final_transport' => $result['transport'],
            'status' => $result['status'],
            'error' => $result['error'],
            'body_preview' => $this->truncateBody($result['body'] ?? ''),
            'attempts' => $result['attempts'],
        ];
    }

    protected function getItem(string $endpoint, array $params = []): ?object
    {
        return $this->normalizeItem($this->get($endpoint, $params));
    }

    protected function request(string $method, string $url, array $data = [], ?string $logContext = null): mixed
    {
        $logContext ??= 'ApiService::' . strtolower($method) . ' [' . $this->extractEndpoint($url) . ']';
        $result = $this->performRequest($method, $url, $data, true, $logContext);

        return $result['ok'] ? $result['decoded'] : null;
    }

    protected function requestSuccessful(string $method, string $url, array $data = [], ?string $logContext = null): bool
    {
        $logContext ??= 'ApiService::' . strtolower($method) . ' [' . $this->extractEndpoint($url) . ']';
        $result = $this->performRequest($method, $url, $data, true, $logContext);

        return $result['ok'];
    }

    protected function performRequest(string $method, string $url, array $data = [], bool $logFailures = true, ?string $logContext = null): array
    {
        $logContext ??= 'ApiService::' . strtolower($method) . ' [' . $this->extractEndpoint($url) . ']';
        $attempts = [];
        $lastFailure = [
            'ok' => false,
            'status' => 0,
            'body' => '',
            'url' => $url,
            'transport' => null,
            'method' => strtoupper($method),
            'decoded' => null,
            'error' => null,
            'attempts' => [],
        ];

        // Estrategia de reintentos (antes se probaban TODAS las combinaciones
        // método × URL × transporte, hasta ~40 s por llamada con la API caída,
        // y las páginas con varias llamadas superaban el límite de 60 s de PHP):
        //  - Error de conexión (host caído / sin red): se marca el host como caído
        //    para el resto de la petición y se pasa a la siguiente URL base.
        //  - Timeout esperando respuesta: no se repite con otro transporte/método
        //    (solo duplicaría la espera); se pasa a la siguiente URL base.
        //  - Otro error de transporte (p. ej. SSL en cURL): se prueba el siguiente transporte.
        //  - HTTP 404/405 en un GET: se reintenta como POST (endpoints antiguos solo POST).
        //  - Cualquier otro HTTP de error: se pasa a la siguiente URL base.
        //  - Escrituras (POST/PUT/DELETE): solo se reintenta si la petición seguro que no llegó
        //    (error de conexión, 404/405). Tras un timeout, otro error de transporte o un 5xx la
        //    API puede haberla procesado ya, y repetirla duplicaría el registro (p. ej. un cliente).
        $escritura = strtoupper($method) !== 'GET';

        foreach ($this->candidateUrls($url) as $candidateUrl) {
            $host = $this->hostKey($candidateUrl);

            if (isset(self::$unreachableHosts[$host])) {
                $attempts[] = [
                    'method' => strtoupper($method),
                    'url' => $candidateUrl,
                    'transport' => null,
                    'status' => 0,
                    'error' => 'Omitido: host sin conexión en un intento anterior (' . self::$unreachableHosts[$host] . ')',
                ];
                $lastFailure = array_merge($lastFailure, [
                    'url' => $candidateUrl,
                    'error' => self::$unreachableHosts[$host],
                    'attempts' => $attempts,
                ]);
                continue;
            }

            foreach ($this->candidateMethods($method) as $candidateMethod) {
                foreach ($this->candidateTransports() as $transport) {
                    $prepared = $this->prepareRequest($candidateMethod, $candidateUrl, $data);

                    try {
                        $response = $this->sendPrepared($prepared, $transport);
                    } catch (\Throwable $e) {
                        $attempts[] = [
                            'method' => $candidateMethod,
                            'url' => $prepared['url'],
                            'transport' => $transport,
                            'status' => 0,
                            'error' => $e->getMessage(),
                        ];
                        $lastFailure = [
                            'ok' => false,
                            'status' => 0,
                            'body' => '',
                            'url' => $prepared['url'],
                            'transport' => $transport,
                            'method' => $candidateMethod,
                            'decoded' => null,
                            'error' => $e->getMessage(),
                            'attempts' => $attempts,
                        ];

                        if ($e->getCode() === self::ERR_CONNECT) {
                            self::$unreachableHosts[$host] = $e->getMessage();
                            continue 3;
                        }

                        if ($escritura) {
                            break 3; // pudo llegar a la API: no se repite
                        }

                        if ($e->getCode() === self::ERR_TIMEOUT) {
                            continue 3;
                        }

                        continue;
                    }

                    $attempts[] = [
                        'method' => $candidateMethod,
                        'url' => $response['url'],
                        'transport' => $response['transport'],
                        'status' => $response['status'],
                        'error' => null,
                    ];

                    if (! $this->isSuccessfulStatus($response['status'])) {
                        $lastFailure = [
                            'ok' => false,
                            'status' => $response['status'],
                            'body' => $response['body'],
                            'url' => $response['url'],
                            'transport' => $response['transport'],
                            'method' => $candidateMethod,
                            'decoded' => null,
                            'error' => null,
                            'attempts' => $attempts,
                        ];

                        if (in_array($response['status'], [404, 405], true)) {
                            continue 2; // siguiente método (GET → POST)
                        }

                        if ($escritura) {
                            break 3; // la API ha respondido: no se repite la escritura
                        }

                        continue 3; // siguiente URL base
                    }

                    $decoded = $this->decodeResponse($response['body'], $logContext, $response['url'], $logFailures);

                    return [
                        'ok' => true,
                        'status' => $response['status'],
                        'body' => $response['body'],
                        'url' => $response['url'],
                        'transport' => $response['transport'],
                        'method' => $candidateMethod,
                        'decoded' => $decoded,
                        'error' => null,
                        'attempts' => $attempts,
                    ];
                }

                // Todos los transportes fallaron con este método: siguiente URL base.
                continue 2;
            }
        }

        if ($logFailures) {
            $this->logFailure($logContext, $lastFailure);
        }

        return $lastFailure;
    }

    protected function sendPrepared(array $request, string $transport): array
    {
        if ($transport === 'curl') {
            if (! function_exists('curl_init')) {
                throw new \RuntimeException('PHP cURL extension is not available.');
            }

            return $this->sendWithCurl($request);
        }

        return $this->sendWithStream($request);
    }

    protected function prepareRequest(string $method, string $url, array $data = []): array
    {
        $method = strtoupper($method);
        $data = $this->sanitizeData($data);
        $headers = [
            'Accept: application/json, text/plain, */*',
            'User-Agent: ' . $this->userAgent,
        ];
        $body = null;
        $bodyFormat = $this->resolveBodyFormat($method);

        if ($method === 'GET' || $bodyFormat === 'query') {
            $query = http_build_query($data, '', '&', PHP_QUERY_RFC3986);
            if ($query !== '') {
                $url .= (str_contains($url, '?') ? '&' : '?') . $query;
            }
        } elseif ($bodyFormat === 'json') {
            $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($body === false) {
                throw new \RuntimeException('Unable to encode JSON payload.');
            }

            $headers[] = 'Content-Type: application/json';
        } else {
            $body = http_build_query($data, '', '&', PHP_QUERY_RFC3986);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }

        return [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
        ];
    }

    protected function sendWithCurl(array $request): array
    {
        $ch = curl_init();

        if ($ch === false) {
            throw new \RuntimeException('Unable to initialize cURL.');
        }

        $options = [
            CURLOPT_URL => $request['url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $request['headers'],
            CURLOPT_CUSTOMREQUEST => $request['method'],
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        ];

        if ($this->forceIpv4 && defined('CURL_IPRESOLVE_V4')) {
            $options[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }

        if ($request['body'] !== null && $request['method'] !== 'GET') {
            $options[CURLOPT_POSTFIELDS] = $request['body'];
        }

        if (str_starts_with($request['url'], 'https://')) {
            $options[CURLOPT_SSL_VERIFYPEER] = $this->verifySsl;
            $options[CURLOPT_SSL_VERIFYHOST] = $this->verifySsl ? 2 : 0;
        }

        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);

        if ($body === false) {
            $error = curl_error($ch) ?: 'Unknown cURL error';
            $errno = curl_errno($ch);
            $connected = (float) curl_getinfo($ch, CURLINFO_CONNECT_TIME) > 0;
            curl_close($ch);

            // 6: no resuelve DNS, 7: conexión rechazada, 28: timeout (de conexión si no llegó a conectar)
            $code = match (true) {
                in_array($errno, [6, 7], true), $errno === 28 && ! $connected => self::ERR_CONNECT,
                $errno === 28 => self::ERR_TIMEOUT,
                default => 0,
            };

            throw new \RuntimeException($error, $code);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => (string) $body,
            'url' => $request['url'],
            'transport' => 'curl',
        ];
    }

    protected function sendWithStream(array $request): array
    {
        $headers = implode("\r\n", $request['headers']);
        $context = stream_context_create([
            'http' => [
                'method' => $request['method'],
                'header' => $headers,
                'content' => $request['body'] ?? '',
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => $this->verifySsl,
                'verify_peer_name' => $this->verifySsl,
                'allow_self_signed' => ! $this->verifySsl,
            ],
        ]);

        $body = @file_get_contents($request['url'], false, $context);
        $responseHeaders = $http_response_header ?? [];
        $status = $this->extractStatusFromHeaders($responseHeaders);

        if ($body === false && $status === 0) {
            // Sin cabeceras de respuesta: no hubo conexión con el servidor.
            $error = error_get_last();
            throw new \RuntimeException($error['message'] ?? 'Unknown stream transport error.', self::ERR_CONNECT);
        }

        return [
            'status' => $status,
            'body' => $body === false ? '' : (string) $body,
            'url' => $request['url'],
            'transport' => 'stream',
        ];
    }

    protected function decodeResponse(string $body, string $logContext, string $url, bool $logFailures): mixed
    {
        $trimmed = trim($this->stripUtf8Bom($body));

        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed);

        if (json_last_error() === JSON_ERROR_NONE) {
            return $this->quitarDecimalesCero($decoded);
        }

        if (! str_starts_with($trimmed, '<')) {
            return $trimmed;
        }

        if ($logFailures) {
            Log::warning($logContext . ' Invalid JSON response', [
                'url' => $url,
                'body' => $this->truncateBody($trimmed),
                'json_error' => json_last_error_msg(),
            ]);
        }

        return null;
    }

    /**
     * Firebird devuelve los NUMERIC como texto con 6 decimales ("2407858.000000"): códigos de
     * albarán, cliente, pedido… salían así en pantalla y en las URLs. Se quitan los decimales
     * cuando son todos cero ("12.500000" se deja igual: es un importe con decimales reales).
     */
    protected function quitarDecimalesCero(mixed $valor): mixed
    {
        if (is_string($valor)) {
            return preg_match('/^(-?\d+)\.0{6}$/', $valor, $m) ? $m[1] : $valor;
        }
        if (is_array($valor)) {
            return array_map(fn ($v) => $this->quitarDecimalesCero($v), $valor);
        }
        if (is_object($valor)) {
            foreach (get_object_vars($valor) as $k => $v) {
                $valor->$k = $this->quitarDecimalesCero($v);
            }
        }

        return $valor;
    }

    protected function normalizeList(mixed $result): array
    {
        $result = $this->unwrapPayload($result);

        if (is_array($result)) {
            return array_values(array_filter(
                array_map([$this, 'toObject'], $result),
                static fn ($item) => $item instanceof \stdClass
            ));
        }

        if (is_object($result)) {
            return [$result];
        }

        return [];
    }

    protected function normalizeItem(mixed $result): ?object
    {
        $result = $this->unwrapPayload($result);

        if (is_array($result)) {
            $first = reset($result);
            return $first === false ? null : $this->toObject($first);
        }

        if (is_object($result)) {
            return $result;
        }

        return null;
    }

    protected function unwrapPayload(mixed $result): mixed
    {
        $payloadKeys = ['data', 'datos', 'resultado', 'result', 'results', 'items', 'rows', 'row'];

        while (is_object($result)) {
            foreach ($payloadKeys as $key) {
                if (property_exists($result, $key)) {
                    $result = $result->{$key};
                    continue 2;
                }
            }

            return $result;
        }

        return $result;
    }

    protected function toObject(mixed $value): ?object
    {
        if (is_object($value)) {
            return $value;
        }

        if (is_array($value)) {
            return json_decode(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return null;
    }

    protected function candidateMethods(string $method): array
    {
        $method = strtoupper($method);

        if ($method === 'GET' && $this->readFallbackPost) {
            return ['GET', 'POST'];
        }

        return [$method];
    }

    protected function candidateTransports(): array
    {
        if ($this->transport === 'curl') {
            return ['curl'];
        }

        if ($this->transport === 'stream') {
            return ['stream'];
        }

        return function_exists('curl_init') ? ['curl', 'stream'] : ['stream'];
    }

    protected function candidateUrls(string $url): array
    {
        $candidates = [$url];

        $apiPrimary = $this->apiBaseUrls[0] ?? null;
        if ($apiPrimary && str_starts_with($url, $apiPrimary)) {
            $suffix = ltrim(substr($url, strlen($apiPrimary)), '/');

            foreach ($this->apiBaseUrls as $baseUrl) {
                $candidates[] = rtrim($baseUrl, '/') . '/' . $suffix;
            }
        }

        $rhPrimary = $this->rhBaseUrls[0] ?? null;
        if ($rhPrimary && str_starts_with($url, $rhPrimary)) {
            $suffix = ltrim(substr($url, strlen($rhPrimary)), '/');

            foreach ($this->rhBaseUrls as $baseUrl) {
                $candidates[] = rtrim($baseUrl, '/') . '/' . $suffix;
            }
        }

        return array_values(array_unique($candidates));
    }

    protected function resolveBodyFormat(string $method): string
    {
        if (strtoupper($method) === 'GET') {
            return 'query';
        }

        return in_array($this->payloadFormat, ['json', 'query', 'form'], true)
            ? $this->payloadFormat
            : 'form';
    }

    protected function sanitizeData(array $data): array
    {
        return array_filter($data, static fn ($value) => $value !== null);
    }

    protected function makeApiUrl(string $endpoint): string
    {
        return ($this->apiBaseUrls[0] ?? '') . ltrim($endpoint, '/');
    }

    protected function makeRhUrl(string $path): string
    {
        return ($this->rhBaseUrls[0] ?? '') . ltrim($path, '/');
    }

    protected function normalizeBaseUrls(string $primary, mixed $fallbacks): array
    {
        $urls = [];

        foreach (array_merge([$primary], $this->toUrlList($fallbacks)) as $url) {
            $url = trim((string) $url);

            if ($url === '') {
                continue;
            }

            $urls[] = rtrim($url, '/') . '/';
        }

        return array_values(array_unique($urls));
    }

    protected function resolveBaseUrls(string $primaryKey, string $fallbackKey): array
    {
        $suffix = $this->environmentSuffix();
        $primary = (string) (config("crm.{$primaryKey}_{$suffix}") ?: config("crm.{$primaryKey}"));
        $fallbacks = config("crm.{$fallbackKey}_{$suffix}");

        if ($fallbacks === null || $fallbacks === '') {
            $fallbacks = config("crm.{$fallbackKey}", []);
        }

        return $this->normalizeBaseUrls($primary, $fallbacks);
    }

    protected function environmentSuffix(): string
    {
        return app()->environment('local') ? 'local' : 'server';
    }

    protected function toUrlList(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return [];
        }

        return array_filter(array_map('trim', explode(',', $value)));
    }

    protected function isSuccessfulStatus(int $status): bool
    {
        return $status >= 200 && $status < 300;
    }

    protected function extractStatusFromHeaders(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d{3})/i', $header, $matches)) {
                return (int) $matches[1];
            }
        }

        return 0;
    }

    protected function hostKey(string $url): string
    {
        $parts = parse_url($url);

        return strtolower(($parts['host'] ?? $url) . ':' . ($parts['port'] ?? (($parts['scheme'] ?? 'http') === 'https' ? 443 : 80)));
    }

    protected function extractEndpoint(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        return ltrim((string) basename($path), '/');
    }

    protected function stripUtf8Bom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    }

    protected function truncateBody(string $body, int $limit = 500): string
    {
        if (strlen($body) <= $limit) {
            return $body;
        }

        return substr($body, 0, $limit) . '...';
    }

    protected function logFailure(string $logContext, array $result): void
    {
        $context = [
            'url' => $result['url'],
            'transport' => $result['transport'],
            'method' => $result['method'],
            'attempts' => $result['attempts'],
        ];

        if ($result['error']) {
            Log::error($logContext . ' ' . $result['error'], $context);
            return;
        }

        Log::warning($logContext . " HTTP {$result['status']}", $context + [
            'body' => $this->truncateBody($result['body'] ?? ''),
        ]);
    }
}
