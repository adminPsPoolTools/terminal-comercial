{{--
  Ventas de clientes por provincia (obtenerVentasClientesProvincias: PROVINCIA, CODIGO, DESCRIPCION, TIMPORTEBASE).
  Dos vistas que se cambian sin recargar: «Por clientes» (cada provincia con su subtotal y sus clientes)
  y «Solo totales» (una fila por provincia). El selector de provincia filtra las dos.
--}}
@php
  $eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
  $grupos = collect($filas)
      ->groupBy(fn ($f) => trim((string) ($f->PROVINCIA ?? '')) ?: 'Sin provincia')
      ->map(fn ($c, $prov) => [
          'provincia' => $prov,
          'total'     => $c->sum(fn ($f) => (float) ($f->TIMPORTEBASE ?? 0)),
          'clientes'  => $c->sortByDesc(fn ($f) => (float) ($f->TIMPORTEBASE ?? 0))->values(),
      ])
      ->sortBy(fn ($g) => [$g['provincia'] === 'Sin provincia', mb_strtoupper($g['provincia'])])
      ->values();
  $total = $grupos->sum('total');
  $nClientes = $grupos->sum(fn ($g) => $g['clientes']->count());
  $codigo = fn ($f) => \App\Http\Controllers\ClientesController::codigoCliente($f->CODIGO ?? $f->CLIENTE ?? '');
@endphp

@if($error)
  <div class="empty-state">No se pudo obtener el listado. Inténtalo de nuevo.</div>
@elseif($grupos->isEmpty())
  <div class="empty-state">Sin datos para el período seleccionado.</div>
@else
<div id="clientes-provincia">
  <div class="flex flex-wrap items-end gap-3 px-4 pt-3">
    <div class="grid w-full grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1 sm:w-auto" role="group" aria-label="Cómo verlo">
      <button type="button" data-vista="clientes" aria-pressed="true"
              class="min-h-[40px] rounded-md px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">Por clientes</button>
      <button type="button" data-vista="totales" aria-pressed="false"
              class="min-h-[40px] rounded-md px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">Solo totales</button>
    </div>
    <div class="w-full min-w-0 sm:w-56">
      <label class="form-label" for="cp-provincia">Provincia</label>
      <select id="cp-provincia" class="form-select">
        <option value="">Todas ({{ $grupos->count() }})</option>
        @foreach($grupos as $i => $g)<option value="{{ $i }}">{{ $g['provincia'] }}</option>@endforeach
      </select>
    </div>
    <p class="w-full text-xs text-slate-500 sm:ml-auto sm:w-auto sm:self-center">
      <span data-resumen>{{ $nClientes }} clientes · {{ $grupos->count() }} provincias</span> ·
      Total <strong class="font-mono text-sm text-slate-900" data-total>{{ $eur($total) }}</strong>
    </p>
  </div>

  {{-- Por clientes: provincia con subtotal y sus clientes debajo --}}
  <div data-vista-tabla="clientes" class="table-wrapper mt-3">
    <table class="crm-table" data-agrupada data-tabla-movil="no">
      <thead><tr><th>Cliente</th><th class="td-right">Base imponible</th></tr></thead>
      @foreach($grupos as $i => $g)
      <tbody data-grupo="{{ $i }}" data-importe="{{ $g['total'] }}" data-clientes="{{ $g['clientes']->count() }}">
        <tr class="fila-grupo bg-marca-50">
          <td class="!whitespace-normal" data-orden="{{ $g['provincia'] === 'Sin provincia' ? '' : $g['provincia'] }}">
            <span class="font-head font-semibold text-marca-900">{{ $g['provincia'] }}</span>
            <span class="ml-1 text-xs text-slate-500">{{ $g['clientes']->count() }} {{ $g['clientes']->count() === 1 ? 'cliente' : 'clientes' }}</span>
          </td>
          <td class="td-right whitespace-nowrap"><span class="font-mono text-sm font-bold text-marca-900">{{ $eur($g['total']) }}</span></td>
        </tr>
        @foreach($g['clientes'] as $f)
        @php $cod = $codigo($f); @endphp
        <tr>
          <td class="!whitespace-normal" data-orden="{{ trim((string) ($f->DESCRIPCION ?? '')) }}">
            @if($cod !== '')
              <a href="{{ route('clientes.detalle', $cod) }}" class="text-sm text-slate-900 hover:text-marca-700 hover:underline">{{ trim((string) ($f->DESCRIPCION ?? '')) ?: 'Cliente ' . $cod }}</a>
              <span class="ml-1 font-mono text-xs text-slate-400">{{ $cod }}</span>
            @else
              <span class="text-sm">{{ trim((string) ($f->DESCRIPCION ?? '')) ?: '—' }}</span>
            @endif
          </td>
          <td class="td-right font-mono text-sm whitespace-nowrap">{{ $eur($f->TIMPORTEBASE ?? 0) }}</td>
        </tr>
        @endforeach
      </tbody>
      @endforeach
    </table>
  </div>

  {{-- Solo totales: una fila por provincia --}}
  <div data-vista-tabla="totales" class="table-wrapper mt-3 hidden">
    <table class="crm-table" data-tabla-movil="no" data-sin-buscador data-filtrable>
      <thead><tr><th>Provincia</th><th class="td-right">Clientes</th><th class="td-right">Total</th><th class="td-right">%</th></tr></thead>
      <tbody>
        @foreach($grupos as $i => $g)
        <tr data-grupo="{{ $i }}">
          <td class="text-sm font-medium !whitespace-normal">{{ $g['provincia'] }}</td>
          <td class="td-right font-mono text-sm">{{ $g['clientes']->count() }}</td>
          <td class="td-right font-mono text-sm whitespace-nowrap">{{ $eur($g['total']) }}</td>
          <td class="td-right font-mono text-xs text-slate-500 whitespace-nowrap">{{ $total ? number_format($g['total'] / $total * 100, 1, ',', '.') : '0' }} %</td>
        </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr class="total-row">
          <td class="text-xs font-semibold text-slate-600">Total</td>
          <td class="td-right font-mono font-bold">{{ $nClientes }}</td>
          <td class="td-right font-mono font-bold whitespace-nowrap">{{ $eur($total) }}</td>
          <td class="td-right font-mono text-xs font-bold">100 %</td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>
<script>
(function () {
  var $raiz = $('#clientes-provincia'), resumen = $raiz.find('[data-resumen]').text(), total = $raiz.find('[data-total]').text();
  function eur(v) { var p = v.toFixed(2).split('.'); return p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + p[1] + ' €'; }
  $raiz.find('[data-vista]').on('click', function () {
    var v = this.getAttribute('data-vista');
    $raiz.find('[data-vista]').attr('aria-pressed', 'false');
    this.setAttribute('aria-pressed', 'true');
    $raiz.find('[data-vista-tabla]').addClass('hidden').filter('[data-vista-tabla="' + v + '"]').removeClass('hidden');
  });
  $('#cp-provincia').on('change', function () {
    var g = this.value;
    $raiz.find('tbody[data-grupo]').each(function () { this.style.display = g === '' || this.getAttribute('data-grupo') === g ? '' : 'none'; });
    var tot = $raiz.find('[data-vista-tabla="totales"] table')[0];      // filtro de tablas.js (data-filtrable)
    $(tot).find('tbody tr[data-grupo]').each(function () { this.__fuera = g !== '' && this.getAttribute('data-grupo') !== g; });
    tot.dispatchEvent(new Event('crm:filtrar'));
    var $sel = $raiz.find('tbody[data-grupo="' + g + '"]');
    $raiz.find('[data-resumen]').text(g === '' ? resumen : $sel.attr('data-clientes') + ' clientes');
    $raiz.find('[data-total]').text(g === '' ? total : eur(+$sel.attr('data-importe')));
    $raiz.find('[data-vista-tabla="totales"] tfoot').toggle(g === '');
  });
})();
</script>
@endif
