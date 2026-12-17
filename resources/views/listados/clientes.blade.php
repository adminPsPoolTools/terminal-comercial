@if(empty($clientes))
  <div class="empty-state">Sin clientes para los filtros indicados.</div>
@else
@php
  $totalImp=0; $totalBen=0; $nBen=0;
  $filas = array_filter((array) $clientes, fn ($r) => ! is_null($r->CODIGO ?? null));
@endphp
<div class="flex items-center justify-between gap-3 px-4 pt-3 text-xs text-slate-500">
  <span>{{ count($filas) }} {{ count($filas) === 1 ? 'cliente' : 'clientes' }}</span>
  <span class="md:hidden">Total <strong class="font-mono text-sm text-slate-900">{{ number_format(array_sum(array_map(fn ($r) => (float) ($r->TIMPORTEBASE ?? 0), $filas)), 2, ',', '.') }} €</strong></span>
</div>

{{-- Móvil: tarjetas --}}
<ul class="md:hidden divide-y divide-slate-100">
  @foreach($filas as $row)
  @php
    $ben = (float) ($row->TIMPORTEBASE ?? 0) != 0 ? ($row->MARGEN * 100) / $row->TIMPORTEBASE : 0;
    $tels = array_unique(array_filter([trim((string) ($row->TELEFONOFIJO ?? '')), trim((string) ($row->TELEFONOMOVIL ?? ''))]));
  @endphp
  <li class="relative px-4 py-3">
    <div class="flex items-start justify-between gap-3">
      <a href="{{ route('clientes.detalle', $row->CODIGO) }}" class="min-w-0 flex-1 break-words text-sm font-medium text-marca-700 after:absolute after:inset-0">{{ $row->DESCRIPCION ?? $row->CODIGO }}</a>
      <span class="shrink-0 font-mono text-sm font-semibold text-slate-900">{{ number_format((float) ($row->TIMPORTEBASE ?? 0), 2, ',', '.') }} €</span>
    </div>
    <p class="mt-1 flex flex-wrap gap-x-3 text-xs text-slate-500">
      <span class="font-mono">{{ $row->CODIGO }}</span>
      @if(! empty($row->DESCRIPCIONCATEGORIA))<span>{{ $row->DESCRIPCIONCATEGORIA }}</span>@endif
      <span>Beneficio: <strong class="{{ $ben >= 0 ? 'text-green-700' : 'text-red-600' }}">{{ number_format($ben, 2, ',', '.') }} %</strong></span>
    </p>
    @if($tels)
    <p class="flex flex-wrap gap-x-4 text-sm">
      @foreach($tels as $tel)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $tel) }}" class="relative z-10 inline-flex min-h-[40px] items-center text-marca-700">{{ $tel }}</a>@endforeach
    </p>
    @endif
  </li>
  @endforeach
</ul>

{{-- Tablet y PC: tabla --}}
<div class="hidden md:block table-wrapper">
  <table class="crm-table">
    <thead><tr><th>Código</th><th>Cliente</th><th>Teléfono</th><th>Categoría</th><th class="td-right">Importe</th><th class="td-right">Beneficio</th></tr></thead>
    <tbody>
      @foreach($clientes as $row)
        @if(!is_null($row->CODIGO ?? null))
        @php
          $totalImp += $row->TIMPORTEBASE ?? 0;
          $ben = ($row->TIMPORTEBASE ?? 0) != 0 ? (($row->MARGEN * 100) / $row->TIMPORTEBASE) : 0;
          if($ben){ $totalBen += $ben; $nBen++; }
        @endphp
        <tr>
          <td class="font-mono text-xs text-slate-400">{{ $row->CODIGO }}</td>
          <td class="font-medium !whitespace-normal min-w-[12rem]"><a href="{{ route('clientes.detalle', $row->CODIGO) }}" class="text-marca-700 hover:underline">{{ $row->DESCRIPCION }}</a></td>
          <td class="text-xs text-slate-500">{{ trim(($row->TELEFONOFIJO ?? '').' '.($row->TELEFONOMOVIL ?? '')) ?: '—' }}</td>
          <td><span class="badge badge-blue text-xs">{{ $row->DESCRIPCIONCATEGORIA ?? '—' }}</span></td>
          <td class="td-right font-mono text-sm">{{ number_format($row->TIMPORTEBASE ?? 0, 2, ',', '.') }}€</td>
          <td class="td-right font-mono text-sm {{ $ben >= 0 ? 'text-emerald-600' : 'text-red-500' }}">{{ round($ben, 2) }}%</td>
        </tr>
        @endif
      @endforeach
    </tbody>
    <tfoot>
      <tr class="total-row">
        <td colspan="3"></td>
        <td class="text-right font-semibold text-xs text-slate-600 pr-2 uppercase tracking-wide">Total</td>
        <td class="td-right font-mono font-bold">{{ number_format($totalImp, 2, ',', '.') }}€</td>
        <td class="td-right font-mono font-bold">{{ $nBen > 0 ? round($totalBen/$nBen, 2) : 0 }}%</td>
      </tr>
    </tfoot>
  </table>
</div>
@endif
