@php
  $fecha = fn ($f) => $f && strtotime($f) ? date('d/m/Y', strtotime($f)) : ($f ?: '—');
@endphp
<div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-white">
  <span class="text-xs text-slate-500">{{ count($temporadas) }} {{ count($temporadas) === 1 ? 'temporada' : 'temporadas' }}</span>
  <a href="{{ route('clientes.editar', $codigo) }}#temporadas" class="btn btn-primary btn-sm min-h-[40px]">{{ count($temporadas) ? 'Editar temporadas y horarios' : '+ Añadir temporada y horario' }}</a>
</div>
@if(empty($temporadas))
  <div class="empty-state">Sin horarios registrados.</div>
@else
<div class="table-wrapper">
  <table class="crm-table" data-tabla="no">
    <thead>
      <tr><th>Temporada</th><th>Desde</th><th>Hasta</th><th>Horario</th></tr>
    </thead>
    <tbody>
      @foreach($temporadas as $t)
      <tr>
        <td class="text-sm font-medium">{{ $t['descripcion'] ?: '—' }}</td>
        <td class="text-xs whitespace-nowrap">{{ $fecha($t['desde']) }}</td>
        <td class="text-xs whitespace-nowrap">{{ $fecha($t['hasta']) }}</td>
        <td class="text-xs">
          @forelse($t['horas'] as $h)
            <span class="inline-block whitespace-nowrap mr-2">{{ $h['desde'] }}–{{ $h['hasta'] }}</span>
          @empty
            <span class="text-slate-400">Sin horas</span>
          @endforelse
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif
