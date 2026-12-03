<?php
/**
 * Renderiza una página del CRM con una API simulada, incrustando (opcional) su listado AJAX,
 * para hacer capturas con Chrome headless sin depender de la API real.
 *
 * Uso: php render.php <uri-pagina> <uri-listado|-> <id-contenedor|-> <salida.html>
 * Se ejecuta desde la raíz del proyecto (capturas.sh ya lo hace).
 */
[$_, $uriPagina, $uriListado, $contenedor, $salida] = $argv + [null, null, '-', '-', null];

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'logging.default' => 'null']);

/** API simulada: 12 filas genéricas con los campos más habituales y textos largos. */
class ApiSimulada extends App\Services\ApiService
{
    protected function performRequest(string $method, string $url, array $data = [], bool $logFailures = true, ?string $logContext = null): array
    {
        $titulos = ['Llamar para confirmar visita de obra', 'Enviar presupuesto revisado de la bomba de calor y la cubierta automática para la comunidad de propietarios', 'Revisión', 'Seguimiento pedido', 'Visita técnica piscina municipal con el jefe de obra'];
        $estados = ['Pendiente', 'Realizado', 'Cancelado', 'Aplazado'];
        $filas = [];
        for ($i = 0; $i < 12; $i++) {
            $filas[] = (object) [
                'CODIGO' => 2600370 + $i, 'FECHA' => '2026-11-' . sprintf('%02d', 10 + $i), 'HORA' => '10:30:00',
                'FECHA_ALTA' => '2026-11-01', 'TITULO' => $titulos[$i % 5], 'DESCRIPCION' => $titulos[($i + 2) % 5],
                'ESTADO' => $estados[$i % 4], 'NOMBRE' => 'MARÍA GONZÁLEZ', 'USUARIO_ULTIMO_ESTADO' => 'MARÍA GONZÁLEZ',
                'CLIENTE' => (string) (5500 + $i), 'C_CODIGO' => (string) (5500 + $i), 'DESCRIPCION_CLIENTE' => 'Piscinas del Mediterráneo S.L.',
                'PROVINCIA' => 'MURCIA', 'POBLACION' => 'MOLINA DE SEGURA', 'TELEFONOFIJO' => '968000000', 'TELEFONOMOVIL' => '600000000',
                'BASEIMPONIBLE' => 1234.5 * ($i + 1), 'TOTAL' => 1493.75 * ($i + 1), 'IMPORTE' => 99.9 * ($i + 1),
                'TIMPORTEBASE' => 1000 + $i, 'MARGEN' => 200, 'VENTAS' => 5000 - $i * 100, 'VISITAS' => $i,
                'EXPEDIENTE' => $i % 2 ? 1003 + $i : 0, 'FECHA_ACTIVAR_ALARMA_AGENDA' => $i % 3 ? '2026-12-15' : null,
                'COMERCIAL' => '9', 'ARTICULO' => 'ART-' . $i, 'DESCRIPCIONCATEGORIA' => 'Instaladores',
                'ESTADO_AGENDA_ASOCIADO' => $i, 'REALIZAR_POR_USUARIO' => 'N', 'GASTO' => 'Dietas', 'MEDIOCOBRO' => 'Tarjeta', 'PAGADO' => 'N',
                'AGENCIA' => '7', 'DESCRIPCION_AGENCIA' => 'TIPSA', 'NEXPEDICION' => '0460010123456', 'LINK_SEGUIMIENTO' => 'https://www.tip-sa.com/es/localizacion-envios?ref=', 'NUMEROBULTOS' => 2, 'PESOTOTAL' => 18.5, 'TIQUET' => $i < 2 ? 2407858 + $i : 0,
            ];
        }
        $ep = basename(parse_url($url, PHP_URL_PATH));
        $esItem = preg_match('/^(obtener(Detalle|Informacion|AgendaPorCodigo|Expediente$|SolicitudPresupuestoPorCodigo)|cargarDetalle|login)/', $ep);
        return ['ok' => true, 'status' => 200, 'body' => '', 'url' => $url, 'transport' => 'simulada',
                'method' => $method, 'decoded' => $esItem ? $filas[0] : $filas, 'error' => null, 'attempts' => []];
    }
}
$app->singleton(App\Services\ApiService::class, ApiSimulada::class);

$get = function (string $uri) use ($app, $kernel) {
    $req = Illuminate\Http\Request::create($uri, 'GET');
    $req->setLaravelSession($s = $app['session']->driver());
    $s->start();
    $s->put('comercial_id', 18);                 // admin: muestra también los filtros de usuario
    $s->put('comercial_nombre', 'Comercial Prueba');
    $res = $kernel->handle($req);
    if ($res->getStatusCode() >= 400) {
        fwrite(STDERR, "HTTP {$res->getStatusCode()} en $uri\n");
        exit(1);
    }
    return $res->getContent();
};

$pagina = $get($uriPagina);

if ($uriListado !== '-' && $contenedor !== '-') {
    $listado = $get($uriListado);
    // El contenedor trae dentro un único div (spinner "Cargando..."): se sustituye por el listado
    $pagina = preg_replace_callback('/(<div id="' . preg_quote($contenedor, '/') . '"[^>]*>).*?<\/div>\s*<\/div>/s',
        fn ($m) => $m[1] . $listado . '</div>', $pagina, 1, $n);
    if (! $n) {
        fwrite(STDERR, "No se encontró el contenedor #$contenedor en $uriPagina\n");
        exit(1);
    }
    // Sin la búsqueda AJAX automática al cargar (fallaría sin servidor y borraría el listado)
    $pagina = preg_replace('/\$\(\s*function\s*\(\)\s*\{\s*buscar\w*\(\);?\s*\}\s*\);/', '', $pagina);
}

// Assets desde disco
$pub = 'file:///' . str_replace('\\', '/', realpath('public'));
$pagina = str_replace('http://localhost/', $pub . '/', $pagina);
// Diagnóstico de anchos
$pagina = str_replace('</body>', '<script src="anchos.js"></script></body>', $pagina);

file_put_contents($salida, $pagina);
echo "ok\n";
