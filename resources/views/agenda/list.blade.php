@php
  $filas = array_values(array_filter($agendas ?? [], fn ($r) => !is_null($r->CODIGO ?? null)));
  $fecha = fn ($v) => ($v && ($t = strtotime((string) $v))) ? date('d/m/Y', $t) : '—';
  $hora  = fn ($v) => $v ? substr((string) $v, 0, 5) : '';
  // Días que faltan hasta la fecha programada (F. Prog. = FECHA_ACTIVAR_ALARMA_AGENDA):
  // positivo si aún no ha llegado, 0 hoy, negativo (en rojo) si ya ha pasado
  $hoy   = strtotime(date('Y-m-d'));
  $dias  = fn ($v) => ($v && ($t = strtotime((string) $v))) ? (int) round((strtotime(date('Y-m-d', $t)) - $hoy) / 86400) : null;
  $diasHtml = function (?int $d) {
      if ($d === null) return '<span class="text-slate-300">—</span>';
      if ($d === 0)    return '<span class="badge badge-yellow">Hoy</span>';
      $texto = $d . ' ' . (abs($d) === 1 ? 'día' : 'días');
      return $d < 0
          ? '<span class="badge badge-red font-bold" title="Vencida hace ' . abs($d) . ' ' . (abs($d) === 1 ? 'día' : 'días') . '">' . $texto . '</span>'
          : '<span class="badge badge-gray" title="Faltan ' . $texto . '">' . $texto . '</span>';
  };
  $claseEstado = function ($estado) {
      $e = strtolower((string) $estado);
      return match (true) {
          str_contains($e, 'realiz') => 'badge-green',
          str_contains($e, 'pendi')  => 'badge-yellow',
          str_contains($e, 'cancel') => 'badge-red',
          default => 'badge-gray',
      };
  };
@endphp

@if(empty($filas))
  <div class="empty-state">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="mx-auto mb-3 text-slate-300"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
    Sin registros
  </div>
@else
  <p class="px-4 pt-3 text-xs text-slate-400">{{ count($filas) }} {{ count($filas) === 1 ? 'agenda' : 'agendas' }}</p>

  {{-- Móvil (< 768px): tarjetas apiladas --}}
  <ul class="md:hidden divide-y divide-slate-100">
    @foreach($filas as $row)
      @php $expediente = (int) ($row->EXPEDIENTE ?? 0); @endphp
      <li class="relative p-4 active:bg-marca-50">
        <div class="flex items-start justify-between gap-3">
          <a href="{{ route('agenda.detalle', $row->CODIGO) }}" class="font-medium text-marca-700 leading-snug break-words min-w-0 after:absolute after:inset-0">
            {{ trim((string) ($row->TITULO ?? '')) ?: 'Sin título' }}
          </a>
          <span class="badge {{ $claseEstado($row->ESTADO ?? '') }} shrink-0">{{ ($row->ESTADO ?? '') ?: '—' }}</span>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
          <span class="font-mono">#{{ $row->CODIGO }}</span>
          <span>{{ $fecha($row->FECHA ?? null) }} {{ $hora($row->HORA ?? null) }}</span>
          @if(!empty($row->USUARIO_ULTIMO_ESTADO))<span>{{ $row->USUARIO_ULTIMO_ESTADO }}</span>@endif
          @if(!empty($row->FECHA_ACTIVAR_ALARMA_AGENDA))<span class="inline-flex items-center gap-1.5">Prog.: {{ $fecha($row->FECHA_ACTIVAR_ALARMA_AGENDA) }} {!! $diasHtml($dias($row->FECHA_ACTIVAR_ALARMA_AGENDA)) !!}</span>@endif
          @if($expediente > 0)
            {{-- relative z-10: queda por encima del enlace que cubre toda la tarjeta --}}
            <a href="{{ route('expedientes.detalle', $expediente) }}" class="relative z-10 badge badge-blue">Exp. {{ $expediente }}</a>
          @endif
        </div>
      </li>
    @endforeach
  </ul>

  {{-- Tablet y escritorio (≥ 768px): tabla con scroll horizontal --}}
  <div class="hidden md:block table-wrapper rounded-xl">
    <table class="crm-table">
      <thead>
        <tr>
          <th>Cód.</th>
          <th>Fecha</th>
          <th>Hora</th>
          <th>Título</th>
          <th>Usuario</th>
          <th>Estado</th>
          <th>F. Prog.</th>
          <th title="Días que faltan hasta la fecha programada (negativo = vencida)">Días</th>
          <th>Expediente</th>
        </tr>
      </thead>
      <tbody>
        @foreach($filas as $row)
          @php $expediente = (int) ($row->EXPEDIENTE ?? 0); @endphp
          <tr>
            <td class="font-mono text-xs"><a href="{{ route('agenda.detalle', $row->CODIGO) }}" class="text-marca-700 hover:underline">{{ $row->CODIGO }}</a></td>
            <td class="font-medium">{{ $fecha($row->FECHA ?? null) }}</td>
            <td>{{ $hora($row->HORA ?? null) ?: '—' }}</td>
            <td class="font-medium" style="max-width:22rem; overflow:hidden; text-overflow:ellipsis" title="{{ $row->TITULO ?? '' }}">
              <a href="{{ route('agenda.detalle', $row->CODIGO) }}" class="text-marca-700 hover:underline">{{ $row->TITULO ?? '—' }}</a>
            </td>
            <td class="text-slate-500 text-xs">{{ $row->USUARIO_ULTIMO_ESTADO ?? '—' }}</td>
            <td><span class="badge {{ $claseEstado($row->ESTADO ?? '') }}">{{ ($row->ESTADO ?? '') ?: '—' }}</span></td>
            <td class="text-slate-500 text-xs">{{ !empty($row->FECHA_ACTIVAR_ALARMA_AGENDA) ? $fecha($row->FECHA_ACTIVAR_ALARMA_AGENDA) : '—' }}</td>
            <td class="text-xs whitespace-nowrap">{!! $diasHtml($dias($row->FECHA_ACTIVAR_ALARMA_AGENDA ?? null)) !!}</td>
            <td class="text-xs">
              @if($expediente > 0)
                <a href="{{ route('expedientes.detalle', $expediente) }}" class="badge badge-blue hover:underline">{{ $expediente }}</a>
              @else
                <span class="text-slate-300">—</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
