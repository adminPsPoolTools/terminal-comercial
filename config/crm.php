<?php

return [

    /*
    |--------------------------------------------------------------------------
    | URL base de la API GesPlane
    |--------------------------------------------------------------------------
    */
    'api_url' => env('CRM_API_URL', 'http://pspool.dyndns.org:10445/ApiGesplanet_TC/public/api/'),
    'api_url_local' => env('CRM_API_URL_LOCAL'),
    'api_url_server' => env('CRM_API_URL_SERVER'),
    'api_fallback_urls' => env('CRM_API_FALLBACK_URLS', ''),
    'api_fallback_urls_local' => env('CRM_API_FALLBACK_URLS_LOCAL', ''),
    'api_fallback_urls_server' => env('CRM_API_FALLBACK_URLS_SERVER', ''),

    /*
    |--------------------------------------------------------------------------
    | URL base de Recursos Humanos
    |--------------------------------------------------------------------------
    */
    'ws_rh' => env('CRM_WS_RH', 'http://pspool.dyndns.org:10445/Recursos_humanos_TC'),
    'ws_rh_local' => env('CRM_WS_RH_LOCAL'),
    'ws_rh_server' => env('CRM_WS_RH_SERVER'),
    'ws_rh_fallback_urls' => env('CRM_WS_RH_FALLBACK_URLS', ''),
    'ws_rh_fallback_urls_local' => env('CRM_WS_RH_FALLBACK_URLS_LOCAL', ''),
    'ws_rh_fallback_urls_server' => env('CRM_WS_RH_FALLBACK_URLS_SERVER', ''),

    /*
    |--------------------------------------------------------------------------
    | Código del comercial técnico fijo
    |--------------------------------------------------------------------------
    */
    'comercial_tecnico' => (int) env('CRM_COMERCIAL_TECNICO', 102),

    /*
    |--------------------------------------------------------------------------
    | Timeout en segundos para las llamadas a la API
    |--------------------------------------------------------------------------
    */
    'api_timeout' => 30,

    /*
    |--------------------------------------------------------------------------
    | Timeout de conexión inicial
    |--------------------------------------------------------------------------
    */
    'api_connect_timeout' => (int) env('CRM_API_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Transporte HTTP: auto, curl o stream
    |--------------------------------------------------------------------------
    */
    'api_transport' => env('CRM_API_TRANSPORT', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Formato del cuerpo para POST/PUT/DELETE: form, json o query
    |--------------------------------------------------------------------------
    */
    'api_payload_format' => env('CRM_API_PAYLOAD_FORMAT', 'form'),

    /*
    |--------------------------------------------------------------------------
    | Verificación SSL para endpoints HTTPS
    |--------------------------------------------------------------------------
    */
    'api_verify_ssl' => filter_var(env('CRM_API_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | User-Agent enviado a la API
    |--------------------------------------------------------------------------
    */
    'api_user_agent' => env('CRM_API_USER_AGENT', 'CRM Comercial Ps-pool'),

    /*
    |--------------------------------------------------------------------------
    | Forzar IPv4 en cURL
    |--------------------------------------------------------------------------
    */
    'api_force_ipv4' => filter_var(env('CRM_API_FORCE_IPV4', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Reintentar lecturas GET como POST x-www-form-urlencoded
    |--------------------------------------------------------------------------
    */
    'api_read_fallback_post' => filter_var(env('CRM_API_READ_FALLBACK_POST', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Carpeta e imágenes
    |--------------------------------------------------------------------------
    */
    'images_folder' => env('IMAGES_FOLDER', 'storage/app/public/imagenes/'),
    'images_url'    => env('IMAGES_URL', '/storage/imagenes/'),

    /*
    |--------------------------------------------------------------------------
    | Dachser
    |--------------------------------------------------------------------------
    */
    'dachser_api_url' => env('DACHSER_API_URL', 'https://comercial.ps-pool.com/dachser_integracion/obtenerURLSeguimiento.php'),
    'dachser_codigo'  => env('DACHSER_CODIGO', '5'),

    /*
    |--------------------------------------------------------------------------
    | Disponibilidad de artículos
    |--------------------------------------------------------------------------
    | Endpoint del sistema antiguo (?articulo=&unidades=) con el texto de Gesplanet
    | ("Disponible", "Disponible el aaaa-mm-dd", "Consulte disponibilidad"). Si no
    | responde, se usa la API (obtenerDisponibilidadArticulo). Vacío = solo la API.
    */
    'url_disponibilidad' => env('CRM_URL_DISPONIBILIDAD', 'https://comercial.ps-pool.com/obtener_disponibilidad_articulo.php'),

    // Fotos de artículos: {url}{codigo}/{codigo}.jpg (el terminal genera y guarda la miniatura)
    'url_fotos_articulos' => env('CRM_URL_FOTOS_ARTICULOS', 'https://comercial.ps-pool.com/carpeta/imagenes/articulos/'),

    /*
    | Enlace de seguimiento por agencia (App\Support\Seguimiento), copiado de la web antigua
    | (informe_albaran.php). Clave = texto que aparece en el nombre de la agencia.
    | Marcadores: {albaran}, {cp} (CP de la dirección de entrega), {agencia_num} ("TIPSA (6141)" → 6141),
    | {expedicion}. Valor null = agencia conocida sin enlace (se explica en pantalla).
    | Si la agencia no está aquí, se usa AGENCIAT.LINK_SEGUIMIENTO + NEXPEDICION.
    */
    'seguimiento_agencias' => [
        'TIPSA'   => env('CRM_SEGUIMIENTO_TIPSA', 'https://www.tip-sa.com/cliente/datos.php?id=003012{agencia_num} {albaran} {cp}'),
        'TDN'     => env('CRM_SEGUIMIENTO_TDN', 'http://tracking.tdnonline.com/consulta_expediciones/tracking?REFERENCIA={albaran}&Aceptar=Aceptar'),
        // Dachser (Azkar): página propia del terminal con su API (ver 'dachser' abajo)
    ],
    'seguimiento_sin_enlace' => [],

    /*
    | API externa (/api/v1/…) para programas de fuera (Gesplanet…). Ver routes/api.php.
    | Tokens en .env: CRM_API_TOKENS=gesplanet:token-largo,otro:otro-token
    */
    'api_externa' => [
        'tokens' => collect(explode(',', (string) env('CRM_API_TOKENS', '')))
            ->map(fn ($par) => array_map('trim', explode(':', $par, 2)))
            ->filter(fn ($par) => count($par) === 2 && $par[0] !== '' && strlen($par[1]) >= 24)
            ->mapWithKeys(fn ($par) => [$par[0] => $par[1]])
            ->all(),
        'por_minuto'   => (int) env('CRM_API_POR_MINUTO', 60),
    ],

    /*
    | Dachser (antes Azkar): seguimiento con su API (App\Services\DachserService).
    | Nº de seguimiento = código del albarán. Solo hay datos de envíos desde 'desde'.
    | La clave va SOLO en .env (CRM_DACHSER_API_KEY), nunca aquí.
    */
    'dachser' => [
        'api_url'        => env('CRM_DACHSER_API_URL', 'https://api-gateway.dachser.com/rest/v2/shipmenthistory?tracking-number='),
        'api_key'        => env('CRM_DACHSER_API_KEY'),
        'codigo_agencia' => env('CRM_DACHSER_CODIGO_AGENCIA', '5'),   // código de Dachser en Gesplanet (AGENCIAT)
        'nombres'        => ['DACHSER', 'AZKAR'],
        'desde'          => env('CRM_DACHSER_DESDE', '2026-01-01'),
        // Enlace público /seguimiento/{albaran}?expires=…&firma=…: firma = HMAC-SHA256("albaran|expires")
        // con esta clave, la misma que $claveSeguimientoDachser de la web antigua (sus enlaces siguen valiendo).
        'clave_firma'    => env('CRM_DACHSER_CLAVE_FIRMA'),
        'dias_enlace'    => (int) env('CRM_DACHSER_DIAS_ENLACE', 30),
        // Dominio de los enlaces públicos (vacío = el del terminal). Ej.: https://seguimiento.ps-pool.com
        'url_publica'    => env('CRM_SEGUIMIENTO_URL_PUBLICA'),
        'por_minuto'     => (int) env('CRM_SEGUIMIENTO_POR_MINUTO', 20),   // límite por IP de las páginas públicas
    ],

    /*
    |--------------------------------------------------------------------------
    | Comerciales con acceso a TODOS los usuarios en agenda/listados
    |--------------------------------------------------------------------------
    */
    'admin_comerciales' => [18, 9, 31],

    'proyecto' => (int) env('CRM_PROYECTO', 1),

    /*
    |--------------------------------------------------------------------------
    | Formato de fecha enviado a la API (formato PHP de date())
    |--------------------------------------------------------------------------
    | Y-m-d es el único que Firebird interpreta sin ambigüedad. Cambiar aquí
    | si algún endpoint de la API espera otro formato (p. ej. 'd.m.Y').
    */
    'api_date_format' => env('CRM_API_DATE_FORMAT', 'Y-m-d'),

];
