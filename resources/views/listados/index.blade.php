{{--
  PC: menú compacto a la izquierda y resultado a la derecha.
  Móvil y tablet (< 1024 px): primero el menú; al elegir, el resultado ocupa la pantalla con «‹ Listados» para volver.
  El listado elegido va en la URL (#ranking-ventas): funciona el botón Atrás y se conserva al volver de una ficha.
--}}
@extends('layouts.app')
@section('title','Listados') @section('page-title','Listados e Informes')
@php
  // slug => [texto corto del menú, icono]. Títulos completos y endpoints en ListadosController::LISTADOS
  $grupos = [
    'Ventas' => [
      'ventas-clientes'   => ['Clientes por provincia', 'users'],
      'ventas-secciones'  => ['Artículos por sección', 'package'],
      'ventas-provincias' => ['Por provincias', 'target'],
      'comparativa-anual' => ['Comparativa anual', 'calendar'],
      'ventas-provincias-anual' => ['Provincias · 3 años', 'target'],
      'ventas-clientes-anual' => ['Clientes · 3 años', 'users'],
      'ranking-ventas'    => ['Top 10 ventas', 'dollar'],
      'ventas-articulos'  => ['Clientes y artículos', 'shopping-cart'],
    ],
    'Clientes' => [
      'clientes-nuevos' => ['Clientes nuevos', 'plus'],
      'clientes'        => ['Listado de clientes', 'list'],
    ],
    'Visitas' => [
      'control-visitas' => ['Control de visitas', 'calendar'],
      'ranking-visitas' => ['Top 10 visitas', 'briefcase'],
    ],
  ];
  $listados = array_filter($listados, fn ($d) => empty($d['oculto']));   // 'oculto' => true en ListadosController::LISTADOS
  $titulos = array_map(fn ($d) => $d['titulo'], $listados) + ['clientes' => 'Listado de clientes'];
  // Un listado nuevo en el controlador sale aunque no se haya colocado en un grupo
  foreach (array_diff_key($titulos, ...array_values($grupos)) as $slug => $titulo) {
    $grupos['Otros'][$slug] = [$titulo, 'list'];
  }
@endphp
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[14rem_minmax(0,1fr)] gap-4 items-start">

  {{-- Menú de listados --}}
  <nav id="menu-listados" aria-label="Listados" class="crm-card p-4 lg:p-2 lg:sticky lg:top-20 space-y-4 lg:space-y-2">
    @foreach($grupos as $grupo => $items)
    <div>
      <h2 class="mb-2 lg:mb-0.5 lg:px-2 lg:pt-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $grupo }}</h2>
      <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-1 gap-2 lg:gap-0.5">
        @foreach($items as $slug => [$texto, $icono])
        <li>
          <a href="#{{ $slug }}" data-listado="{{ $slug }}" data-titulo="{{ $titulos[$slug] }}" title="{{ $titulos[$slug] }}"
             class="flex h-full min-h-[56px] lg:min-h-[36px] items-center gap-2.5 rounded-lg border border-slate-200 lg:border-transparent px-3 lg:px-2 py-2 lg:py-1.5 text-sm font-medium leading-tight text-slate-700 hover:bg-marca-50 hover:text-marca-700 aria-[current=true]:bg-marca-700 aria-[current=true]:text-white">
            @include('partials.icon', ['name' => $icono])
            <span class="min-w-0 break-words">{{ $texto }}</span>
          </a>
        </li>
        @endforeach
      </ul>
    </div>
    @endforeach
  </nav>

  {{-- Resultado --}}
  <div id="panel-listado" class="hidden lg:block min-w-0">
    <div id="listado-vacio" class="crm-card px-4 py-16 text-center text-sm text-slate-500">Elige un listado del menú de la izquierda.</div>

    <div id="div-listado" class="crm-card hidden">
      <div class="space-y-3 border-b border-slate-100 p-4">
        <div class="flex items-center gap-3">
          <a href="#" class="btn btn-secondary btn-sm min-h-[40px] shrink-0 lg:hidden">‹ Listados</a>
          <h2 id="listado-title" class="min-w-0 flex-1 break-words font-head font-semibold leading-tight text-slate-900"></h2>
        </div>
        <div id="filtros-listados" data-filtros class="flex flex-wrap items-end gap-3">
          <div class="grid w-full grid-cols-4 gap-1 rounded-lg bg-slate-100 p-1 sm:w-auto" role="group" aria-label="Periodo">
            @foreach(['mes' => 'Este mes', 'mes-ant' => 'Mes ant.', 'anio' => 'Este año', 'anio-ant' => 'Año ant.'] as $p => $t)
            <button type="button" data-periodo="{{ $p }}" aria-pressed="false"
                    class="min-h-[40px] whitespace-nowrap rounded-md px-1 sm:px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">{{ $t }}</button>
            @endforeach
          </div>
          <div class="grid w-full grid-cols-2 gap-3 sm:flex sm:w-auto">
            <div class="min-w-0"><label class="form-label" for="inp-desde">Desde</label><input id="inp-desde" type="date" class="form-input" value="{{ date('Y-m-01') }}"></div>
            <div class="min-w-0" id="caja-hasta"><label class="form-label" for="inp-hasta">Hasta</label><input id="inp-hasta" type="date" class="form-input" value="{{ date('Y-m-t') }}"></div>
          </div>
          {{-- Solo para «Ventas por cliente y artículo» --}}
          <div id="filtros-articulos" class="hidden w-full"><div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap">
            <div class="min-w-0"><label class="form-label" for="f-articulo">Artículo</label><input id="f-articulo" type="search" class="form-input" placeholder="Descripción…" autocomplete="off"></div>
            <div class="min-w-0 lg:w-44"><label class="form-label" for="f-provincia">Provincia</label>
              <select id="f-provincia" class="form-select" data-buscable><option value="">Todas</option>
                @foreach($provincias as $p)<option value="{{ $p->CODIGO ?? '' }}">{{ $p->DESCRIPCION ?? '' }}</option>@endforeach
              </select></div>
            <div class="min-w-0 lg:w-44"><label class="form-label" for="f-poblacion">Población</label>
              <select id="f-poblacion" class="form-select" data-buscable data-vacio="Elige antes una provincia."><option value="">Todas</option></select></div>
            <div class="min-w-0 lg:w-44"><label class="form-label" for="f-seccion">Sección</label>
              <select id="f-seccion" class="form-select" data-buscable><option value="">Todas</option>
                @foreach($secciones as $s)<option value="{{ trim((string) ($s->CODIGO ?? '')) }}">{{ $s->DESCRIPCION ?? '' }}</option>@endforeach
              </select></div>
            <div class="min-w-0 lg:w-44"><label class="form-label" for="f-grupo">Grupo</label>
              <select id="f-grupo" class="form-select" data-buscable data-vacio="Elige antes una sección."><option value="">Todos</option></select></div>
          </div></div>
          <button id="btn-buscar" type="button" onclick="buscar()" class="btn btn-secondary hidden min-h-[40px] lg:inline-flex" title="Volver a cargar">@include('partials.icon', ['name' => 'refresh']) Refrescar</button>
        </div>
      </div>
      <div id="div-listado-content"></div>
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
  var actual = null, $desde = $('#inp-desde'), $hasta = $('#inp-hasta');
  window.listadoExtra = {};

  // ── Periodo ──
  function iso(a, m, d) { var f = new Date(a, m, d); return f.getFullYear() + '-' + ('0' + (f.getMonth() + 1)).slice(-2) + '-' + ('0' + f.getDate()).slice(-2); }
  function rango(p) {
    var h = new Date(), a = h.getFullYear(), m = h.getMonth();
    return { 'mes': [iso(a, m, 1), iso(a, m + 1, 0)], 'mes-ant': [iso(a, m - 1, 1), iso(a, m, 0)],
             'anio': [iso(a, 0, 1), iso(a, 11, 31)], 'anio-ant': [iso(a - 1, 0, 1), iso(a - 1, 11, 31)] }[p];
  }
  function marcarPeriodo() {
    $('[data-periodo]').each(function () {
      var r = rango(this.getAttribute('data-periodo'));
      this.setAttribute('aria-pressed', r[0] === $desde.val() && r[1] === $hasta.val());
    });
  }
  $('[data-periodo]').on('click', function () {
    var r = rango(this.getAttribute('data-periodo'));
    $desde.val(r[0]); $hasta.val(r[1]);
    buscar();
  });

  // ── Cargar el listado elegido ──
  window.buscar = function () {
    marcarPeriodo();
    try { sessionStorage.setItem('listados', JSON.stringify([$desde.val(), $hasta.val()])); } catch (e) {}
    if (actual) CRM.listado('#div-listado-content', '{{ route('listados.index') }}/' + actual,
      $.extend({ fecha_desde: $desde.val(), fecha_hasta: $hasta.val() }, window.listadoExtra, actual === 'ventas-articulos' ? {
        articulo: $('#f-articulo').val(), provincia: $('#f-provincia').val(), poblacion: $('#f-poblacion').val(),
        seccion: $('#f-seccion').val(), grupo: $('#f-grupo').val()
      } : {}), 'Error al cargar el listado. Inténtalo de nuevo.');
  };
  function mostrar() {
    var $a = $('[data-listado]').removeAttr('aria-current').filter(function () { return '#' + this.getAttribute('data-listado') === location.hash; });
    if (($a.attr('data-listado') || null) !== actual) window.listadoExtra = {};   // opciones del propio listado (p. ej. agrupar)
    actual = $a.attr('data-listado') || null;
    $a.attr('aria-current', 'true');
    // Móvil y tablet: o el menú o el resultado, nunca los dos
    $('#menu-listados').toggleClass('hidden lg:block', !!actual);
    $('#panel-listado').toggleClass('hidden lg:block', !actual);
    $('#listado-vacio').toggleClass('hidden', !!actual);
    $('#div-listado').toggleClass('hidden', !actual);
    $('#listado-title').text($a.attr('data-titulo') || '');
    $('#caja-hasta').toggleClass('hidden', actual === 'clientes');   // solo admite «ventas desde»
    $('#filtros-articulos').toggleClass('hidden', actual !== 'ventas-articulos');
    window.scrollTo(0, 0);
    if (actual) buscar();
  }

  try { var g = JSON.parse(sessionStorage.getItem('listados')); if (g) { $desde.val(g[0]); $hasta.val(g[1]); } } catch (e) {}
  CRM.provinciaPoblacion('#f-provincia', '#f-poblacion');
  // Sección → sus grupos (se vacía el grupo al momento)
  $('#f-seccion').on('change', function () {
    var v = this.value, $g = $('#f-grupo').html('<option value="">Todos</option>');
    if (v) $.getJSON('{{ route("listados.grupos") }}', { seccion: v }, function (grupos) {
      if ($('#f-seccion').val() !== v) return;
      grupos.forEach(function (g) { $('<option>').val(g.codigo).text(g.nombre).appendTo($g); });
    });
  });
  CRM.autoFiltros('filtros-listados', buscar);
  $(window).on('hashchange', mostrar);
  $(mostrar);
})();
</script>
@endpush
