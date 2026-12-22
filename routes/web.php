<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AlbaranesController;
use App\Http\Controllers\ArticulosController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\ExpedientesController;
use App\Http\Controllers\GastosController;
use App\Http\Controllers\IncidenciasController;
use App\Http\Controllers\ListadosController;
use App\Http\Controllers\ObjetivosController;
use App\Http\Controllers\PedidosController;
use App\Http\Controllers\PresupuestosController;
use App\Http\Controllers\RrhhController;
use App\Http\Controllers\SolicitudesController;
use App\Http\Controllers\VisitasController;
use Illuminate\Support\Facades\Route;

// ── Home / Login ─────────────────────────────────────────────────────────────
Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/login', function () {
    return redirect()->route('home');
})->name('login');

// ── Auth API endpoints ────────────────────────────────────────────────────────
Route::post('/auth/login',          [AuthController::class, 'loginComercial'])->name('auth.login');
Route::post('/auth/login-rrhh',     [AuthController::class, 'loginRrhh'])->name('auth.login.rrhh');
Route::post('/auth/logout',         [AuthController::class, 'logout'])->name('auth.logout');
Route::get('/auth/alarmas',         [AuthController::class, 'alarmas'])->name('auth.alarmas');
Route::get('/auth/alarmas-tecnico', [AuthController::class, 'alarmasTecnico'])->name('auth.alarmas.tecnico');

// ── Recursos Humanos (fichaje) ────────────────────────────────────────────────
// Fuera del grupo de comercial: se entra con la sesión de EMPLEADO (auth.login.rrhh).
// El controlador comprueba session('rrhh_id').
Route::get('/rrhh',          [RrhhController::class, 'index'])->name('rrhh.index');
Route::get('/rrhh/estado',   [RrhhController::class, 'estado'])->name('rrhh.estado');
Route::get('/rrhh/registros', [RrhhController::class, 'registros'])->name('rrhh.registros');
Route::post('/rrhh/fichar',  [RrhhController::class, 'fichar'])->name('rrhh.fichar');
Route::post('/rrhh/salir',   [RrhhController::class, 'salir'])->name('rrhh.salir');

// ── Rutas protegidas ──────────────────────────────────────────────────────────
// Seguimiento público de Dachser (sin iniciar sesión), limitado por IP:
//   /dachser/{albaran}  solo con el albarán → firma y redirige a /seguimiento/{albaran}?expires=…&firma=…
//   /api_dachser.php?codigo=…  enlaces de la web antigua
Route::middleware('throttle:seguimiento')->controller(\App\Http\Controllers\SeguimientoPublicoController::class)->group(function () {
    Route::get('/seguimiento/{albaran}', 'ver')->where('albaran', '[0-9]+')->name('seguimiento.publico');
    Route::get('/dachser/{albaran}', 'abrir')->where('albaran', '[0-9]+([.,]0+)?')->name('seguimiento.dachser');
    Route::get('/api_dachser.php', 'antiguo')->name('seguimiento.antiguo');
});

Route::middleware('auth.comercial')->group(function () {

    // Agenda
    Route::get('/agenda',       [AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/agenda/list',  [AgendaController::class, 'list'])->name('agenda.list');
    Route::get('/agenda/{codigo}',         [AgendaController::class, 'detalle'])->name('agenda.detalle')->where('codigo', '[0-9]+');
    Route::post('/agenda/{codigo}/estado', [AgendaController::class, 'cambiarEstado'])->name('agenda.estado')->where('codigo', '[0-9]+');

    // Clientes
    Route::get('/clientes',                    [ClientesController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/list',               [ClientesController::class, 'list'])->name('clientes.list');
    Route::get('/clientes/buscar',             [ClientesController::class, 'buscarJson'])->name('clientes.buscar');
    Route::get('/clientes/crear',              [ClientesController::class, 'crear'])->name('clientes.crear');
    Route::get('/clientes/comprobar-cif',      [ClientesController::class, 'comprobarCif'])->name('clientes.comprobar-cif');
    Route::post('/clientes',                   [ClientesController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{codigo}/editar',    [ClientesController::class, 'editar'])->name('clientes.editar');
    Route::post('/clientes/{codigo}/actualizar', [ClientesController::class, 'update'])->name('clientes.update');
    Route::get('/clientes/{codigo}',           [ClientesController::class, 'detalle'])->name('clientes.detalle');

    // Artículos
    Route::get('/articulos',      [ArticulosController::class, 'index'])->name('articulos.index');
    Route::get('/articulos/list', [ArticulosController::class, 'list'])->name('articulos.list');
    // Los códigos de artículo son texto (pueden llevar "/", espacios…): van en ?codigo=
    Route::get('/articulos/resumen',        [ArticulosController::class, 'resumen'])->name('articulos.resumen');
    Route::get('/articulos/foto',           [ArticulosController::class, 'foto'])->name('articulos.foto');
    Route::get('/articulos/disponibilidad', [ArticulosController::class, 'disponibilidad'])->name('articulos.disponibilidad');

    // Presupuestos
    Route::get('/presupuestos',             [PresupuestosController::class, 'index'])->name('presupuestos.index');
    Route::get('/presupuestos/list',        [PresupuestosController::class, 'list'])->name('presupuestos.list');
    Route::get('/presupuestos/poblaciones', [PresupuestosController::class, 'poblaciones'])->name('presupuestos.poblaciones');
    Route::get('/presupuestos/{codigo}',            [PresupuestosController::class, 'detalle'])->name('presupuestos.detalle');
    Route::get('/presupuestos/{codigo}/estado',     [PresupuestosController::class, 'estado'])->name('presupuestos.estado');
    Route::get('/presupuestos/estados/batch',       [PresupuestosController::class, 'estadosBatch'])->name('presupuestos.estados.batch');
    Route::post('/presupuestos/{codigo}/actualizar',[PresupuestosController::class, 'update'])->name('presupuestos.update');

    // Expedientes
    Route::get('/expedientes',      [ExpedientesController::class, 'index'])->name('expedientes.index');
    Route::get('/expedientes/list', [ExpedientesController::class, 'list'])->name('expedientes.list');
    Route::get('/expedientes/{codigo}', [ExpedientesController::class, 'detalle'])->name('expedientes.detalle')->where('codigo', '[0-9]+');

    // Gastos
    Route::get('/gastos',      [GastosController::class, 'index'])->name('gastos.index');
    Route::get('/gastos/list', [GastosController::class, 'list'])->name('gastos.list');
    Route::get('/gastos/nuevo', [GastosController::class, 'crear'])->name('gastos.crear');
    Route::post('/gastos', [GastosController::class, 'guardar'])->name('gastos.store');
    Route::get('/gastos/{codigo}', [GastosController::class, 'detalle'])->name('gastos.detalle')->where('codigo', '[0-9]+');
    Route::post('/gastos/{codigo}', [GastosController::class, 'guardar'])->name('gastos.update')->where('codigo', '[0-9]+');

    // Archivos subidos (originales en la carpeta compartida de Gesplanet, leídos vía API)
    Route::get('/archivos/{modulo}/{codigo}/{archivo}', [\App\Http\Controllers\ArchivosController::class, 'ver'])
        ->name('archivos.ver')
        ->where(['modulo' => '[a-z_]+', 'codigo' => '[0-9]+', 'archivo' => '[A-Za-z0-9._-]+']);

    // Pedidos (list before wildcard)
    Route::get('/pedidos',          [PedidosController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/list',     [PedidosController::class, 'list'])->name('pedidos.list');
    Route::get('/pedidos/{codigo}', [PedidosController::class, 'detalle'])->name('pedidos.detalle');

    // Albaranes
    Route::get('/albaranes/{codigo}/seguimiento', [AlbaranesController::class, 'seguimiento'])->name('albaranes.seguimiento')->where('codigo', '[0-9]+');
    Route::get('/albaranes/{codigo}', [AlbaranesController::class, 'detalle'])->name('albaranes.detalle');

    // Visitas comerciales
    Route::get('/visitas',          [VisitasController::class, 'index'])->name('visitas.index');
    Route::get('/visitas/list',     [VisitasController::class, 'list'])->name('visitas.list');
    Route::get('/visitas/datos-cliente', [VisitasController::class, 'datosCliente'])->name('visitas.datos-cliente');
    Route::get('/visitas/crear',    [VisitasController::class, 'crear'])->name('visitas.crear');
    Route::post('/visitas',         [VisitasController::class, 'store'])->name('visitas.store');
    Route::get('/visitas/{codigo}', [VisitasController::class, 'detalle'])->name('visitas.detalle');
    Route::get('/visitas/{codigo}/editar', [VisitasController::class, 'editar'])->name('visitas.editar');
    Route::post('/visitas/{codigo}', [VisitasController::class, 'actualizar'])->name('visitas.actualizar')->where('codigo', '[0-9]+');

    // Solicitudes de presupuesto
    Route::get('/solicitudes',          [SolicitudesController::class, 'index'])->name('solicitudes.index');
    Route::get('/solicitudes/list',     [SolicitudesController::class, 'list'])->name('solicitudes.list');
    Route::get('/solicitudes/correos',  [SolicitudesController::class, 'correos'])->name('solicitudes.correos');
    Route::get('/solicitudes/expedientes', [SolicitudesController::class, 'expedientes'])->name('solicitudes.expedientes');
    Route::get('/solicitudes/crear',    [SolicitudesController::class, 'crear'])->name('solicitudes.crear');
    Route::post('/solicitudes',         [SolicitudesController::class, 'store'])->name('solicitudes.store');
    Route::get('/solicitudes/{codigo}', [SolicitudesController::class, 'detalle'])->name('solicitudes.detalle');
    Route::post('/solicitudes/{codigo}', [SolicitudesController::class, 'actualizar'])->name('solicitudes.actualizar')->where('codigo', '[0-9]+');

    // Listados
    Route::get('/listados',                 [ListadosController::class, 'index'])->name('listados.index');
    Route::get('/listados/clientes',        [ListadosController::class, 'clientes'])->name('listados.clientes');
    Route::get('/listados/grupos',          [ListadosController::class, 'grupos'])->name('listados.grupos');
    // ventas-clientes, ventas-secciones, clientes-nuevos, ... (ver ListadosController::LISTADOS)
    Route::get('/listados/{tipo}',          [ListadosController::class, 'ver'])->name('listados.ver')
        ->where('tipo', implode('|', array_keys(ListadosController::LISTADOS)));

    // Objetivos
    Route::get('/objetivos', [ObjetivosController::class, 'index'])->name('objetivos.index');

    // Incidencias SAT
    Route::get('/incidencias',      [IncidenciasController::class, 'index'])->name('incidencias.index');
    Route::get('/incidencias/list', [IncidenciasController::class, 'list'])->name('incidencias.list');


    // Cliente — tabs AJAX
    Route::get('/clientes/{codigo}/contactos',            [ClientesController::class, 'tabContactos'])->name('clientes.tab.contactos');
    Route::get('/clientes/{codigo}/direcciones',          [ClientesController::class, 'tabDirecciones'])->name('clientes.tab.direcciones');
    Route::get('/clientes/{codigo}/visitas',              [ClientesController::class, 'tabVisitas'])->name('clientes.tab.visitas');
    Route::get('/clientes/{codigo}/incidencias',          [ClientesController::class, 'tabIncidencias'])->name('clientes.tab.incidencias');
    Route::get('/clientes/{codigo}/solicitudes',          [ClientesController::class, 'tabSolicitudes'])->name('clientes.tab.solicitudes');
    Route::get('/clientes/{codigo}/ventas-sgfa',          [ClientesController::class, 'tabVentasSgfa'])->name('clientes.tab.ventas-sgfa');
    Route::get('/clientes/{codigo}/articulos-vendidos',   [ClientesController::class, 'tabArticulosVendidos'])->name('clientes.tab.articulos-vendidos');
    Route::get('/clientes/{codigo}/llamadas',             [ClientesController::class, 'tabLlamadas'])->name('clientes.tab.llamadas');
    Route::get('/clientes/{codigo}/albaranes',            [ClientesController::class, 'tabAlbaranes'])->name('clientes.tab.albaranes');
    Route::get('/clientes/{codigo}/horarios',             [ClientesController::class, 'tabHorarios'])->name('clientes.tab.horarios');
});
