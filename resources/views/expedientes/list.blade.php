@php
  $filas = collect($expedientes ?? [])->filter(fn ($r) => ! is_null($r->CODIGO ?? null));
  $fecha = fn ($f) => $f ? (strtotime($f) ? date('d/m/Y', strtotime($f)) : $f) : '—';
  $comercial = fn ($r) => $vendedores[trim((string) ($r->COMERCIAL ?? ''))] ?? ($r->COMERCIAL ?? '—');
@endphp
@if($filas->isEmpty())
  <x-vacio>Sin expedientes para los filtros seleccionados.</x-vacio>
@else
<div class="px-4 pt-3 text-xs text-slate-500">{{ $filas->count() }} {{ $filas->count() === 1 ? 'expediente' : 'expedientes' }}</div>

{{-- Móvil: tarjetas (toda la tarjeta abre el expediente) --}}
<ul class="md:hidden divide-y divide-slate-100">
  @foreach($filas as $row)
    @php $codigo = trim((string) $row->CODIGO); @endphp
    <li class="relative px-4 py-3 active:bg-marca-50">
      <div class="flex items-start gap-3">
        <div class="flex-1 min-w-0">
          <a href="{{ route('expedientes.detalle', $codigo) }}" class="font-medium text-slate-900 break-words after:absolute after:inset-0">{{ $row->DESCRIPCION ?? 'Sin descripción' }}</a>
          <div class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-slate-500">
            <span class="font-mono font-semibold text-marca-700">#{{ $codigo }}</span>
            <span>{{ $fecha($row->FECHA_ALTA ?? null) }}</span>
            <span class="truncate max-w-full">{{ $comercial($row) }}</span>
          </div>
        </div>
        <x-estado :texto="$row->ESTADO ?? null" class="shrink-0" />
      </div>
    </li>
  @endforeach
</ul>

{{-- Tablet y escritorio: tabla --}}
<div class="hidden md:block table-wrapper rounded-xl">
  <table class="crm-table">
    <thead><tr><th>Código</th><th>Fecha</th><th>Descripción</th><th>Estado</th><th>Comercial</th></tr></thead>
    <tbody>
      @foreach($filas as $row)
        @php $codigo = trim((string) $row->CODIGO); @endphp
        <tr>
          <td><a href="{{ route('expedientes.detalle', $codigo) }}" class="inline-block py-2 font-mono text-xs font-semibold text-marca-700 hover:underline" title="Ver expediente {{ $codigo }}">{{ $codigo }}</a></td>
          <td class="text-xs whitespace-nowrap">{{ $fecha($row->FECHA_ALTA ?? null) }}</td>
          <td class="text-sm font-medium"><span class="block max-w-[22rem] truncate" title="{{ $row->DESCRIPCION ?? '' }}">{{ $row->DESCRIPCION ?? '—' }}</span></td>
          <td><x-estado :texto="$row->ESTADO ?? null" /></td>
          <td class="text-xs text-slate-500">{{ $comercial($row) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif
