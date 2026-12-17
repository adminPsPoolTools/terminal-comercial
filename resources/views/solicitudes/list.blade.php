@php
  $fecha = fn ($f) => ($t = strtotime((string) $f)) ? date('d/m/Y', $t) : ($f ?: '—');
  $euros = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
  $hoy = strtotime('today');
  $filas = collect($solicitudes)->filter(fn ($r) => ! is_null($r->CODIGO ?? null))->map(function ($r) use ($hoy) {
      $t = strtotime((string) ($r->FECHA ?? ''));
      $r->dias    = $t ? max(0, (int) round(($hoy - strtotime(date('Y-m-d', $t))) / 86400)) : 0;
      $r->espera  = match ($r->dias) { 0 => 'Hoy', 1 => 'Hace 1 día', default => "Hace {$r->dias} días" };
      $r->hora    = substr(trim((string) ($r->HORA ?? '')), 0, 5);
      $r->cliente = trim((string) ($r->DESCRIPCION_CLIENTE ?? '')) ?: $r->CLIENTE;
      return $r;
  })->values();
@endphp
@if($filas->isEmpty())
  <x-vacio>No hay solicitudes en estas fechas.</x-vacio>
@else
{{-- Móvil y tablet: tarjetas --}}
<ul class="lg:hidden grid grid-cols-1 md:grid-cols-2 pt-2">
  @foreach($filas as $row)
    <li class="relative border-b border-slate-100 px-4 py-3 active:bg-marca-50">
      <div class="flex items-start justify-between gap-3">
        <a href="{{ route('solicitudes.detalle', $row->CODIGO) }}" class="min-w-0 break-words font-medium text-slate-900 after:absolute after:inset-0">{{ $row->cliente ?: '—' }}</a>
        @if(! $row->PRESUPUESTO)<x-estado texto="Pendiente" class="shrink-0" />@elseif(! empty($row->ESTADO_PRESUPUESTO))<x-estado :texto="$row->ESTADO_PRESUPUESTO" class="shrink-0" />@endif
      </div>
      <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500">
        <span class="font-mono font-semibold text-marca-700">#{{ $row->CODIGO }}</span>
        <span>{{ $fecha($row->FECHA ?? null) }} {{ $row->hora }}</span>
        <span>{{ $row->DESC_CARACTER ?? '' }}</span>
        <span>{{ $row->DESCRIPCIONCATEGORIA ?? '' }}</span>
        @if($verComercial)<span>{{ $row->NOMBRE_COMERCIAL ?? '' }}</span>@endif
      </div>
      @if($row->PRESUPUESTO)
        <div class="mt-2 flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 text-sm">
          <a href="{{ route('presupuestos.detalle', $row->PRESUPUESTO) }}" class="relative z-10 flex min-h-[40px] items-center font-medium text-marca-700">Presupuesto {{ $row->PRESUPUESTO }}</a>
          @isset($row->BASEIMPONIBLE)<span class="font-mono font-semibold text-slate-900">{{ $euros($row->BASEIMPONIBLE) }}</span>@endisset
        </div>
      @else
        <p class="mt-1 text-xs text-slate-500">Sin presupuesto · {{ mb_strtolower($row->espera) }}</p>
      @endif
    </li>
  @endforeach
</ul>

{{-- Escritorio: tabla. Los data-* son los que usan los filtros de solicitudes/index --}}
<div class="hidden lg:block table-wrapper rounded-xl">
  <table class="crm-table" data-paginar="10" data-filtrable>
    <thead><tr>
      <th>Código</th><th>Fecha</th><th>Hora</th><th>Cliente</th><th>Carácter</th><th>Categoría</th>
      @if($verComercial)<th>Comercial</th>@endif
      <th>Presupuesto</th><th>Estado</th><th class="td-right">Base imp.</th>
    </tr></thead>
    <tbody>
      @foreach($filas as $row)
        <tr data-situacion="{{ $row->PRESUPUESTO ? 'hechas' : 'pendientes' }}" data-dias="{{ $row->dias }}" data-importe="{{ (float) ($row->BASEIMPONIBLE ?? 0) }}"
            data-cliente="{{ $row->cliente }}" data-caracter="{{ trim((string) ($row->DESC_CARACTER ?? '')) }}" data-categoria="{{ trim((string) ($row->DESCRIPCIONCATEGORIA ?? '')) }}"
            data-estado="{{ $row->PRESUPUESTO ? trim((string) ($row->ESTADO_PRESUPUESTO ?? '')) : '' }}">
          <td><a href="{{ route('solicitudes.detalle', $row->CODIGO) }}" class="inline-block py-2 font-mono text-xs font-semibold text-marca-700 hover:underline">{{ $row->CODIGO }}</a></td>
          <td class="whitespace-nowrap text-xs">{{ $fecha($row->FECHA ?? null) }}</td>
          <td class="text-xs">{{ $row->hora ?: '—' }}</td>
          <td class="min-w-[10rem] !whitespace-normal text-sm">@if($row->CLIENTE)<a href="{{ route('clientes.detalle', $row->CLIENTE) }}" class="text-marca-700 hover:underline">{{ $row->cliente }}</a>@else — @endif</td>
          <td class="whitespace-nowrap text-xs">{{ $row->DESC_CARACTER ?? '—' }}</td>
          <td class="text-xs">{{ $row->DESCRIPCIONCATEGORIA ?? '—' }}</td>
          @if($verComercial)<td class="text-xs">{{ $row->NOMBRE_COMERCIAL ?? '—' }}</td>@endif
          <td class="whitespace-nowrap text-xs" data-orden="{{ $row->PRESUPUESTO }}">
            @if($row->PRESUPUESTO)<a href="{{ route('presupuestos.detalle', $row->PRESUPUESTO) }}" class="inline-block py-2 font-mono font-semibold text-marca-700 hover:underline">{{ $row->PRESUPUESTO }}</a>@else<span class="text-slate-500">{{ $row->espera }}</span>@endif
          </td>
          <td>@if(! $row->PRESUPUESTO)<x-estado texto="Pendiente" />@else<x-estado :texto="$row->ESTADO_PRESUPUESTO ?? null" />@endif</td>
          <td class="td-right whitespace-nowrap font-mono text-sm">{{ $row->PRESUPUESTO && isset($row->BASEIMPONIBLE) ? $euros($row->BASEIMPONIBLE) : '—' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif
<script>window.Solicitudes && Solicitudes.listo();</script>
