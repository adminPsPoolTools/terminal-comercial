{{--
  Ventas de artículos agrupadas por sección, grupo o familia.
  obtenerVentasSeccionesDetalle: SECCION, DESCRIPCION_SECCION, GRUPO, DESCRIPCION_GRUPO, FAMILIA, DESCRIPCION_FAMILIA,
  ARTICULO, DESCRIPCION_ARTICULO, TCANTIDAD, TIMPORTEBASE. Si la API solo tiene obtenerVentasSecciones ($detalle = false)
  no hay grupo, familia ni unidades: solo se agrupa por sección.
  La agrupación se pide al servidor (agrupar=…, sin volver a consultar la API: ListadosController la guarda 5 min);
  la vista «Por artículos / Solo totales» y el selector de grupo se cambian en el navegador.
--}}
@php
  $niveles = ['seccion' => ['Sección', 'SECCION', 'DESCRIPCION_SECCION'], 'grupo' => ['Grupo', 'GRUPO', 'DESCRIPCION_GRUPO'],
              'familia' => ['Familia', 'FAMILIA', 'DESCRIPCION_FAMILIA']];
  if (! $detalle) { $niveles = array_slice($niveles, 0, 1, true); $agrupar = 'seccion'; }
  [$nombreNivel, $cCodigo, $cNombre] = $niveles[$agrupar];
  $unidades = $detalle;
  $eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
  $num = fn ($v) => number_format((float) $v, 0, ',', '.');
  $limpio = fn ($v) => preg_replace('/[.,]0+$/', '', trim((string) $v));

  $grupos = collect($filas)
      ->groupBy(fn ($f) => $limpio($f->{$cCodigo} ?? ''))
      ->map(function ($c, $cod) use ($cNombre, $nombreNivel) {
          $nombre = trim((string) ($c->first()->{$cNombre} ?? ''));
          return [
              'codigo'    => $cod,
              'nombre'    => $nombre !== '' ? $nombre : ($cod !== '' ? "{$nombreNivel} {$cod}" : 'Sin ' . mb_strtolower($nombreNivel)),
              'sin'       => $cod === '' && $nombre === '',
              'total'     => $c->sum(fn ($f) => (float) ($f->TIMPORTEBASE ?? 0)),
              'unidades'  => $c->sum(fn ($f) => (float) ($f->TCANTIDAD ?? 0)),
              'articulos' => $c->sortByDesc(fn ($f) => (float) ($f->TIMPORTEBASE ?? 0))->values(),
          ];
      })
      ->sortBy(fn ($g) => [$g['sin'], mb_strtoupper($g['nombre'])])
      ->values();
  $total = $grupos->sum('total');
  $nArt  = $grupos->sum(fn ($g) => $g['articulos']->count());
@endphp

@if($error)
  <div class="empty-state">No se pudo obtener el listado. Inténtalo de nuevo.</div>
@elseif($grupos->isEmpty())
  <div class="empty-state">Sin datos para el período seleccionado.</div>
@else
<div id="ventas-secciones" class="space-y-3 pt-3">
  <div class="flex flex-wrap items-end gap-3 px-4">
    <div class="w-full sm:w-auto">
      <span class="form-label">Agrupar por</span>
      <div class="grid grid-cols-3 gap-1 rounded-lg bg-slate-100 p-1" role="group" aria-label="Agrupar por">
        @foreach(['seccion' => 'Sección', 'grupo' => 'Grupo', 'familia' => 'Familia'] as $n => $t)
          <button type="button" data-agrupar="{{ $n }}" aria-pressed="{{ $n === $agrupar ? 'true' : 'false' }}" @disabled(! isset($niveles[$n]))
                  class="min-h-[40px] rounded-md px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 disabled:cursor-not-allowed disabled:opacity-40 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">{{ $t }}</button>
        @endforeach
      </div>
    </div>
    <div class="w-full sm:w-auto">
      <span class="form-label">Ver</span>
      <div class="grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1" role="group" aria-label="Cómo verlo">
        <button type="button" data-vista="articulos" aria-pressed="true" class="min-h-[40px] rounded-md px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">Por artículos</button>
        <button type="button" data-vista="totales" aria-pressed="false" class="min-h-[40px] rounded-md px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">Solo totales</button>
      </div>
    </div>
    <div class="w-full min-w-0 sm:w-64">
      <label class="form-label" for="vs-grupo">{{ $nombreNivel }}</label>
      <select id="vs-grupo" class="form-select" data-buscable>
        <option value="">{{ $agrupar === 'seccion' ? 'Todas' : ($agrupar === 'grupo' ? 'Todos' : 'Todas') }} ({{ $grupos->count() }})</option>
        @foreach($grupos as $i => $g)<option value="{{ $i }}">{{ $g['nombre'] }}{{ $g['codigo'] !== '' ? ' · ' . $g['codigo'] : '' }}</option>@endforeach
      </select>
    </div>
    <p class="w-full text-xs text-slate-500 lg:ml-auto lg:w-auto lg:self-center">
      <span data-resumen>{{ $num($nArt) }} artículos</span> · Total <strong class="font-mono text-sm text-slate-900" data-total>{{ $eur($total) }}</strong>
    </p>
  </div>
  @unless($detalle)
    <p class="mx-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Para agrupar por grupo o familia y ver las unidades, hace falta la función <code>obtenerVentasSeccionesDetalle</code> en la API (ahora no existe o da error).</p>
  @endunless

  {{-- Por artículos: cada grupo con su subtotal y sus artículos --}}
  <div data-vista-tabla="articulos" class="table-wrapper">
    <table class="crm-table" data-agrupada data-tabla-movil="no">
      <thead><tr><th>Artículo</th>@if($unidades)<th class="td-right">Unidades</th>@endif<th class="td-right">Base imponible</th></tr></thead>
      @foreach($grupos as $i => $g)
      <tbody data-grupo="{{ $i }}" data-importe="{{ $g['total'] }}" data-articulos="{{ $g['articulos']->count() }}">
        <tr class="fila-grupo bg-marca-50">
          <td class="!whitespace-normal" data-orden="{{ $g['sin'] ? '' : $g['nombre'] }}">
            <span class="font-head font-semibold text-marca-900">{{ $g['nombre'] }}</span>
            @if($g['codigo'] !== '')<span class="ml-1 font-mono text-xs text-slate-500">{{ $g['codigo'] }}</span>@endif
            <span class="ml-1 text-xs text-slate-500">· {{ $g['articulos']->count() }} {{ $g['articulos']->count() === 1 ? 'artículo' : 'artículos' }}</span>
          </td>
          @if($unidades)<td class="td-right whitespace-nowrap"><span class="font-mono text-sm font-bold text-marca-900">{{ $num($g['unidades']) }}</span></td>@endif
          <td class="td-right whitespace-nowrap"><span class="font-mono text-sm font-bold text-marca-900">{{ $eur($g['total']) }}</span></td>
        </tr>
        @foreach($g['articulos'] as $f)
        <tr>
          <td class="!whitespace-normal" data-orden="{{ trim((string) ($f->DESCRIPCION_ARTICULO ?? '')) }}">
            <span class="text-sm text-slate-900">{{ trim((string) ($f->DESCRIPCION_ARTICULO ?? '')) ?: '—' }}</span>
            <span class="ml-1 font-mono text-xs text-slate-400">{{ trim((string) ($f->ARTICULO ?? '')) }}</span>
          </td>
          @if($unidades)<td class="td-right font-mono text-sm whitespace-nowrap">{{ $num($f->TCANTIDAD ?? 0) }}</td>@endif
          <td class="td-right font-mono text-sm whitespace-nowrap">{{ $eur($f->TIMPORTEBASE ?? 0) }}</td>
        </tr>
        @endforeach
      </tbody>
      @endforeach
    </table>
  </div>

  {{-- Solo totales: una fila por grupo --}}
  <div data-vista-tabla="totales" class="table-wrapper hidden">
    <table class="crm-table" data-tabla-movil="no" data-filtrable>
      <thead><tr><th>{{ $nombreNivel }}</th><th class="td-right hidden sm:table-cell">Artículos</th>@if($unidades)<th class="td-right">Unidades</th>@endif<th class="td-right">Total</th><th class="td-right hidden sm:table-cell">%</th></tr></thead>
      <tbody>
        @foreach($grupos as $i => $g)
        <tr data-grupo="{{ $i }}">
          <td class="text-sm font-medium !whitespace-normal" data-orden="{{ $g['sin'] ? '' : $g['nombre'] }}">{{ $g['nombre'] }}@if($g['codigo'] !== '') <span class="font-mono text-xs text-slate-400">{{ $g['codigo'] }}</span>@endif</td>
          <td class="td-right font-mono text-sm hidden sm:table-cell">{{ $num($g['articulos']->count()) }}</td>
          @if($unidades)<td class="td-right font-mono text-sm">{{ $num($g['unidades']) }}</td>@endif
          <td class="td-right font-mono text-sm whitespace-nowrap">{{ $eur($g['total']) }}</td>
          <td class="td-right font-mono text-xs text-slate-500 whitespace-nowrap hidden sm:table-cell">{{ $total ? number_format($g['total'] / $total * 100, 1, ',', '.') : '0' }} %</td>
        </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr class="total-row">
          <td class="text-xs font-semibold text-slate-600">Total</td>
          <td class="td-right font-mono font-bold hidden sm:table-cell">{{ $num($nArt) }}</td>
          @if($unidades)<td class="td-right font-mono font-bold">{{ $num($grupos->sum('unidades')) }}</td>@endif
          <td class="td-right font-mono font-bold whitespace-nowrap">{{ $eur($total) }}</td>
          <td class="td-right font-mono text-xs font-bold hidden sm:table-cell">100 %</td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>
<script>
(function () {
  var $raiz = $('#ventas-secciones'), resumen = $raiz.find('[data-resumen]').text(), total = $raiz.find('[data-total]').text();
  function eur(v) { var p = v.toFixed(2).split('.'); return p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + p[1] + ' €'; }
  $raiz.find('[data-agrupar]').on('click', function () {
    if (this.getAttribute('aria-pressed') === 'true') return;
    window.listadoExtra = $.extend(window.listadoExtra || {}, { agrupar: this.getAttribute('data-agrupar') });
    window.buscar();
  });
  $raiz.find('[data-vista]').on('click', function () {
    var v = this.getAttribute('data-vista');
    $raiz.find('[data-vista]').attr('aria-pressed', 'false');
    this.setAttribute('aria-pressed', 'true');
    $raiz.find('[data-vista-tabla]').addClass('hidden').filter('[data-vista-tabla="' + v + '"]').removeClass('hidden');
  });
  $('#vs-grupo').on('change', function () {
    var g = this.value;
    $raiz.find('tbody[data-grupo]').each(function () { this.style.display = g === '' || this.getAttribute('data-grupo') === g ? '' : 'none'; });
    var tot = $raiz.find('[data-vista-tabla="totales"] table')[0];
    $(tot).find('tbody tr[data-grupo]').each(function () { this.__fuera = g !== '' && this.getAttribute('data-grupo') !== g; });
    tot.dispatchEvent(new Event('crm:filtrar'));
    var $sel = $raiz.find('tbody[data-grupo="' + g + '"]');
    $raiz.find('[data-resumen]').text(g === '' ? resumen : $sel.attr('data-articulos') + ' artículos');
    $raiz.find('[data-total]').text(g === '' ? total : eur(+$sel.attr('data-importe')));
    $(tot).find('tfoot').toggle(g === '');
  });
})();
</script>
@endif
