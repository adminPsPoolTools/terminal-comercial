@if(empty($expedientes))
  <div class="empty-state">Sin expedientes para los filtros seleccionados.</div>
@else
<div class="table-wrapper rounded-xl">
  <table class="crm-table">
    <thead><tr><th>Código</th><th>Fecha</th><th>Descripción</th><th>Estado</th><th>Comercial</th></tr></thead>
    <tbody>
      @foreach($expedientes as $row)
        @if(!is_null($row->CODIGO ?? null))
        <tr>
          <td><a href="{{ route('expedientes.detalle', trim((string) $row->CODIGO)) }}" class="inline-block py-2 font-mono text-xs font-semibold text-blue-600 hover:underline" title="Ver expediente {{ $row->CODIGO }}">{{ $row->CODIGO }}</a></td>
          <td class="text-xs">{{ $row->FECHA_ALTA ?? '—' }}</td>
          <td class="max-w-xs truncate text-sm font-medium">{{ $row->DESCRIPCION ?? '—' }}</td>
          <td><span class="badge {{ str_contains(strtolower($row->ESTADO ?? ''), 'abiert') ? 'badge-green' : (str_contains(strtolower($row->ESTADO ?? ''), 'cerr') ? 'badge-gray' : 'badge-yellow') }}">{{ $row->ESTADO ?? '—' }}</span></td>
          <td class="text-xs text-slate-500">{{ $vendedores[trim((string) ($row->COMERCIAL ?? ''))] ?? ($row->COMERCIAL ?? '—') }}</td>
        </tr>
        @endif
      @endforeach
    </tbody>
  </table>
</div>
@endif
