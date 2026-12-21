@php
  $filas = collect($gastos ?? [])->filter(fn ($r) => ! is_null($r->CODIGO ?? null));
  $total = $filas->sum(fn ($r) => (float) ($r->IMPORTE ?? 0));
  $euros = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
  $fecha = fn ($f) => $f ? (strtotime($f) ? date('d/m/Y', strtotime($f)) : $f) : '—';
@endphp
@if(! empty($fallo))
  <div class="m-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 break-words">No se han podido cargar todos los gastos. {{ $fallo }}</div>
@endif
@if($filas->isEmpty())
  <x-vacio>Sin gastos para los filtros seleccionados.</x-vacio>
@else
<div class="flex items-center justify-between px-4 pt-3 text-xs text-slate-500">
  <span>{{ $filas->count() }} {{ $filas->count() === 1 ? 'gasto' : 'gastos' }}</span>
  <span class="md:hidden">Total <strong class="font-mono text-sm text-slate-900">{{ $euros($total) }}</strong></span>
</div>

{{-- Móvil: tarjetas (toda la tarjeta abre el gasto) --}}
<ul class="md:hidden divide-y divide-slate-100">
  @foreach($filas as $row)
    @php $codigo = trim((string) $row->CODIGO); @endphp
    <li class="relative px-4 py-3 active:bg-marca-50">
      <div class="flex items-start gap-3">
        <div class="flex-1 min-w-0">
          <a href="{{ route('gastos.detalle', $codigo) }}" class="font-medium text-slate-900 after:absolute after:inset-0">{{ $row->GASTO ?? 'Gasto' }}</a>
          @if(! empty($row->COMENTARIO))<p class="text-sm text-slate-600 break-words">{{ $row->COMENTARIO }}</p>@endif
          <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500">
            <span class="font-mono font-semibold text-marca-700">#{{ $codigo }}</span>
            <span>{{ $fecha($row->FECHA ?? null) }}</span>
            <span>{{ $row->MEDIOCOBRO ?? '' }}</span>
          </div>
        </div>
        <div class="shrink-0 text-right">
          <div class="font-mono font-semibold text-slate-900">{{ $euros($row->IMPORTE ?? 0) }}</div>
          <x-estado :texto="$row->conDocumento ? '📎 Con documento' : 'Sin documento'" :color="$row->conDocumento ? 'green' : 'yellow'" class="mt-1" />
        </div>
      </div>
    </li>
  @endforeach
</ul>

{{-- Tablet y escritorio: tabla --}}
<div class="hidden md:block table-wrapper rounded-xl">
  <table class="crm-table">
    <thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Comentario</th><th>Medio de pago</th><th>Documento</th><th class="td-right">Importe</th></tr></thead>
    <tbody>
      @foreach($filas as $row)
        @php $codigo = trim((string) $row->CODIGO); @endphp
        <tr>
          <td><a href="{{ route('gastos.detalle', $codigo) }}" class="inline-block py-2 font-mono text-xs font-semibold text-marca-700 hover:underline" title="Ver gasto {{ $codigo }}">{{ $codigo }}</a></td>
          <td class="text-xs whitespace-nowrap">{{ $fecha($row->FECHA ?? null) }}</td>
          <td class="text-xs text-slate-500">{{ $row->GASTO ?? '—' }}</td>
          <td class="text-sm"><span class="block max-w-[20rem] truncate" title="{{ $row->COMENTARIO ?? '' }}">{{ $row->COMENTARIO ?? '—' }}</span></td>
          <td class="text-xs">{{ $row->MEDIOCOBRO ?? '—' }}</td>
          <td><x-estado :texto="$row->conDocumento ? '📎 Sí' : 'No'" :color="$row->conDocumento ? 'green' : 'yellow'" /></td>
          <td class="td-right font-mono text-sm font-semibold whitespace-nowrap">{{ $euros($row->IMPORTE ?? 0) }}</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot><tr class="total-row"><td colspan="6" class="td-right font-semibold text-xs text-slate-600 pr-4">Total</td><td class="td-right font-mono font-bold whitespace-nowrap">{{ $euros($total) }}</td></tr></tfoot>
  </table>
</div>
@endif
