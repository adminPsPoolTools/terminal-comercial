{{--
  Comparativa anual (obtenerVentasComparativaAnual): una fila por año (ANO) con {MES}_VTA, _BFO, _CAN y _LITROS.
  Se muestra al revés: un mes por fila y un año por columna, con la variación del último año frente al anterior.
  Las cuatro medidas se pintan en el servidor y se cambia de una a otra sin recargar.
--}}
@php
  $meses = ['ENERO' => 'Ene', 'FEBRERO' => 'Feb', 'MARZO' => 'Mar', 'ABRIL' => 'Abr', 'MAYO' => 'May', 'JUNIO' => 'Jun',
            'JULIO' => 'Jul', 'AGOSTO' => 'Ago', 'SEPTIEMBRE' => 'Sep', 'OCTUBRE' => 'Oct', 'NOVIEMBRE' => 'Nov', 'DICIEMBRE' => 'Dic'];
  $medidas = ['VTA' => ['Ventas', true], 'BFO' => ['Beneficio', true], 'CAN' => ['Unidades', false], 'LITROS' => ['Litros', false]];
  $porAnio = collect($filas)->filter(fn ($f) => isset($f->ANO))->keyBy(fn ($f) => (int) $f->ANO)->sortKeys();
  $anios   = $porAnio->keys()->all();
  $ult     = end($anios);
  $prev    = count($anios) > 1 ? $anios[count($anios) - 2] : null;
  $val     = fn ($anio, $mes, $m) => (float) ($porAnio[$anio]->{$mes . '_' . $m} ?? 0);
  // En móvil sin «€», para que quepan tres años y la variación
  $fmt     = fn ($v, $euros) => new \Illuminate\Support\HtmlString(e(number_format($v, 0, ',', '.')) . ($euros ? '<span class="hidden sm:inline"> €</span>' : ''));
  $var     = function ($a, $b) {
      if (! $b || ! $a) return null;   // sin datos aún (mes por llegar) o sin base
      return ($a - $b) / abs($b) * 100;
  };
@endphp

@if($error)
  <div class="empty-state">No se pudo obtener el listado. Inténtalo de nuevo.</div>
@elseif(empty($anios))
  <div class="empty-state">Sin datos para el período seleccionado.</div>
@else
<div id="comparativa">
  <div class="flex flex-wrap items-center justify-between gap-3 px-4 pt-3">
    <div class="grid w-full grid-cols-4 gap-1 rounded-lg bg-slate-100 p-1 sm:w-auto" role="group" aria-label="Qué comparar">
      @foreach($medidas as $m => [$texto])
        <button type="button" data-medida="{{ $m }}" aria-pressed="{{ $m === 'VTA' ? 'true' : 'false' }}"
                class="min-h-[40px] rounded-md px-1 sm:px-3 text-xs font-semibold text-slate-600 hover:text-marca-700 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">{{ $texto }}</button>
      @endforeach
    </div>
    @if($prev)<p class="text-xs text-slate-500">Variación: {{ $ult }} frente a {{ $prev }}</p>@endif
  </div>

  @foreach($medidas as $m => [$texto, $euros])
  <div data-tabla-medida="{{ $m }}" @class(['table-wrapper mt-3', 'hidden' => $m !== 'VTA'])>
    <table class="crm-table tabla-densa" data-tabla-movil="no" data-sin-buscador data-paginar="no">
      <thead>
        <tr>
          <th>Mes</th>
          @foreach($anios as $a)<th class="td-right">{{ $a }}</th>@endforeach
          @if($prev)<th class="td-right">Var.</th>@endif
        </tr>
      </thead>
      <tbody>
        @foreach(array_keys($meses) as $nMes => $mes) @php $corto = $meses[$mes]; @endphp
        @php $v = $prev ? $var($val($ult, $mes, $m), $val($prev, $mes, $m)) : null; @endphp
        <tr>
          <td class="text-sm font-medium" data-orden="{{ $nMes + 1 }}"><span title="{{ ucfirst(mb_strtolower($mes)) }}">{{ $corto }}</span></td>
          @foreach($anios as $a)
            <td class="td-right font-mono text-xs sm:text-sm whitespace-nowrap">{{ $fmt($val($a, $mes, $m), $euros) }}</td>
          @endforeach
          @if($prev)
            <td class="td-right font-mono text-xs whitespace-nowrap">
              @if($v === null)<span class="text-slate-400">—</span>
              @else<span @class(['text-green-700' => $v >= 0, 'text-red-600' => $v < 0])>{{ $v >= 0 ? '+' : '' }}{{ number_format($v, 0, ',', '.') }} %</span>@endif
            </td>
          @endif
        </tr>
        @endforeach
      </tbody>
      <tfoot>
        @php
          $tot = fn ($a) => array_sum(array_map(fn ($mes) => $val($a, $mes, $m), array_keys($meses)));
          $vt  = $prev ? $var($tot($ult), $tot($prev)) : null;
        @endphp
        <tr class="total-row">
          <td class="text-xs font-semibold text-slate-600">Total</td>
          @foreach($anios as $a)<td class="td-right font-mono font-bold whitespace-nowrap">{{ $fmt($tot($a), $euros) }}</td>@endforeach
          @if($prev)
            <td class="td-right font-mono text-xs font-bold whitespace-nowrap">
              @if($vt === null)—@else<span @class(['text-green-700' => $vt >= 0, 'text-red-600' => $vt < 0])>{{ $vt >= 0 ? '+' : '' }}{{ number_format($vt, 0, ',', '.') }} %</span>@endif
            </td>
          @endif
        </tr>
      </tfoot>
    </table>
  </div>
  @endforeach
</div>
<script>
$('#comparativa [data-medida]').on('click', function () {
  var m = this.getAttribute('data-medida');
  $('#comparativa [data-medida]').attr('aria-pressed', 'false');
  this.setAttribute('aria-pressed', 'true');
  $('#comparativa [data-tabla-medida]').addClass('hidden').filter('[data-tabla-medida="' + m + '"]').removeClass('hidden');
});
</script>
@endif
