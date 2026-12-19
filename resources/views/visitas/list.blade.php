@php
  $fecha = fn ($f) => ($t = strtotime((string) $f)) ? date('d/m/Y', $t) : ($f ?: '—');
  $filas = collect($visitas)->filter(fn ($r) => ! is_null($r->CODIGO ?? null))->map(function ($r) {
      $r->CODIGO     = \App\Http\Controllers\ClientesController::codigoCliente($r->CODIGO);
      $r->hora       = substr(trim((string) ($r->HORA ?? '')), 0, 5);
      $r->cliente    = trim((string) ($r->DESCRIPCION_CLIENTE ?? '')) ?: $r->CLIENTE;
      $r->comentario = trim((string) ($r->COMENTARIO ?? '')) ?: trim((string) ($r->COMENTARIO_MOTIVO ?? ''));
      return $r;
  })->values();
@endphp
@if($filas->isEmpty())
  <x-vacio>No hay visitas en estas fechas.</x-vacio>
@else
{{-- Móvil y tablet: tarjetas --}}
<ul class="lg:hidden grid grid-cols-1 md:grid-cols-2 pt-2">
  @foreach($filas as $row)
    <li class="relative border-b border-slate-100 px-4 py-3 active:bg-marca-50">
      <a href="{{ route('visitas.detalle', $row->CODIGO) }}" class="block break-words font-medium text-slate-900 after:absolute after:inset-0">{{ $row->cliente ?: '—' }}</a>
      <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500">
        <span class="font-mono font-semibold text-marca-700">#{{ $row->CODIGO }}</span>
        <span>{{ $fecha($row->FECHA ?? null) }} {{ $row->hora }}</span>
        @if($row->tipo)<span>{{ $row->tipo }}</span>@endif
        @if($row->motivo)<span>{{ $row->motivo }}</span>@endif
        @if($verComercial)<span>{{ $row->NOMBRE_COMERCIAL ?? '' }}</span>@endif
      </div>
      @if($row->comentario)<p class="mt-1 line-clamp-2 break-words text-sm text-slate-600">{{ $row->comentario }}</p>@endif
    </li>
  @endforeach
</ul>

{{-- Escritorio: tabla. Los data-* son los que usan los filtros de visitas/index --}}
<div class="hidden lg:block table-wrapper rounded-xl">
  <table class="crm-table" data-paginar="10" data-filtrable>
    <thead><tr>
      <th>Código</th><th>Fecha</th><th>Hora</th><th>Cliente</th><th>Tipo</th><th>Motivo</th>
      @if($verComercial)<th>Comercial</th>@endif
      <th>Comentario</th>
    </tr></thead>
    <tbody>
      @foreach($filas as $row)
        <tr data-tipo="{{ $row->tipo }}" data-cliente="{{ $row->cliente }}" data-motivo="{{ $row->motivo }}">
          <td><a href="{{ route('visitas.detalle', $row->CODIGO) }}" class="inline-block py-2 font-mono text-xs font-semibold text-marca-700 hover:underline">{{ $row->CODIGO }}</a></td>
          <td class="whitespace-nowrap text-xs">{{ $fecha($row->FECHA ?? null) }}</td>
          <td class="text-xs">{{ $row->hora ?: '—' }}</td>
          <td class="min-w-[10rem] !whitespace-normal text-sm">@if($row->CLIENTE)<a href="{{ route('clientes.detalle', $row->CLIENTE) }}" class="text-marca-700 hover:underline">{{ $row->cliente }}</a>@else — @endif</td>
          <td class="whitespace-nowrap text-xs">{{ $row->tipo ?: '—' }}</td>
          <td class="text-xs">{{ $row->motivo ?: '—' }}</td>
          @if($verComercial)<td class="text-xs">{{ $row->NOMBRE_COMERCIAL ?? '—' }}</td>@endif
          <td class="text-sm"><span class="block max-w-[22rem] truncate" title="{{ $row->comentario }}">{{ $row->comentario ?: '—' }}</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif
<script>window.Visitas && Visitas.listo();</script>
