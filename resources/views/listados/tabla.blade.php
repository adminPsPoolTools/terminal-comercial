{{-- Tabla genérica para los listados de ListadosController::LISTADOS --}}
@php
  $fmt = function ($v, $tipo) {
      if ($v === null || $v === '') return '—';
      return match ($tipo) {
          'money' => number_format((float) $v, 2, ',', '.') . ' €',
          'int'   => number_format((float) $v, 0, ',', '.'),
          'date'  => ($t = strtotime((string) $v)) ? date('d/m/Y', $t) : $v,
          default => trim((string) $v),
      };
  };
  $totales = [];
  foreach ($columnas as [$campo, $etq, $tipo]) {
      if ($tipo === 'money') $totales[$campo] = array_sum(array_map(fn ($f) => (float) ($f->{$campo} ?? 0), $filas));
  }

  // Tarjeta de móvil: nombre (enlazado a la ficha si hay código de cliente), importe a la derecha y el resto debajo
  $campos   = array_column($columnas, 0);
  $cTitulo  = collect(['DESCRIPCION', 'DES_CLIENTE', 'DESCRIPCION_ARTICULO'])->first(fn ($c) => in_array($c, $campos, true), $campos[0]);
  $cCliente = collect($columnas)->firstWhere(2, 'cliente')[0] ?? null;
  $cImporte = collect($columnas)->firstWhere(2, 'money')[0] ?? null;
@endphp

@if(!empty($resumen))
<div class="flex flex-wrap gap-2 px-4 pt-3">
  @foreach($resumen as $etq => $valor)
    <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-100 text-sm">
      <span class="text-slate-500">{{ $etq }}:</span> <strong>{{ $valor }}</strong>
    </div>
  @endforeach
</div>
@endif

@if($error)
  <div class="empty-state">No se pudo obtener el listado. Inténtalo de nuevo.</div>
@elseif(empty($filas))
  <div class="empty-state">Sin datos para el período seleccionado.</div>
@else
<div class="flex items-center justify-between gap-3 px-4 pt-3 text-xs text-slate-500">
  <span>{{ count($filas) }} {{ count($filas) === 1 ? 'resultado' : 'resultados' }}</span>
  @if($cImporte)<span class="md:hidden">Total <strong class="font-mono text-sm text-slate-900">{{ $fmt($totales[$cImporte], 'money') }}</strong></span>@endif
</div>

{{-- Móvil: tarjetas --}}
<ul class="md:hidden divide-y divide-slate-100">
  @foreach($filas as $f)
  @php $cod = $cCliente ? \App\Http\Controllers\ClientesController::codigoCliente($f->{$cCliente} ?? '') : ''; @endphp
  <li class="relative px-4 py-3">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0 flex-1 break-words text-sm font-medium">
        @if($cod !== '')
          <a href="{{ route('clientes.detalle', $cod) }}" class="text-marca-700 after:absolute after:inset-0">{{ $fmt($f->{$cTitulo} ?? null, 'text') }}</a>
        @else
          <span class="text-slate-900">{{ $fmt($f->{$cTitulo} ?? null, 'text') }}</span>
        @endif
      </div>
      @if($cImporte)<span class="shrink-0 font-mono text-sm font-semibold text-slate-900">{{ $fmt($f->{$cImporte} ?? 0, 'money') }}</span>@endif
    </div>
    <p class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-slate-500">
      @foreach($columnas as [$campo, $etq, $tipo])
        @continue(in_array($campo, [$cTitulo, $cImporte], true) || trim((string) ($f->{$campo} ?? '')) === '')
        @if($tipo === 'cliente')<span class="font-mono">{{ $cod }}</span>
        @elseif($tipo === 'text' && ! in_array($campo, ['EXPEDIENTE', 'NUMERO_FACTURA', 'SERIE'], true))<span class="break-words">{{ $fmt($f->{$campo}, $tipo) }}</span>
        @else<span>{{ $etq }}: <strong class="font-semibold text-slate-700">{{ $fmt($f->{$campo}, $tipo) }}</strong></span>@endif
      @endforeach
    </p>
  </li>
  @endforeach
</ul>

{{-- Tablet y PC: tabla --}}
<div class="hidden md:block table-wrapper">
  <table class="crm-table" @if(!empty($paginar)) data-paginar="{{ $paginar }}" @endif>
    <thead>
      <tr>
        @foreach($columnas as [$campo, $etq, $tipo])
          <th class="{{ in_array($tipo, ['money','int']) ? 'td-right' : '' }}">{{ $etq }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($filas as $f)
      <tr>
        @foreach($columnas as [$campo, $etq, $tipo])
          @php $v = $f->{$campo} ?? null; @endphp
          @if($tipo === 'cliente' && $v !== null && $v !== '')
            @php $v = \App\Http\Controllers\ClientesController::codigoCliente($v); @endphp
            <td class="font-mono text-xs"><a href="{{ route('clientes.detalle', $v) }}" class="text-marca-700 hover:underline">{{ $v }}</a></td>
          @else
            <td class="{{ in_array($tipo, ['money','int']) ? 'td-right font-mono text-sm whitespace-nowrap' : ($campo === $cTitulo || str_starts_with($campo, 'DES') ? 'text-sm !whitespace-normal min-w-[12rem]' : 'text-sm') }}">{{ $fmt($v, $tipo) }}</td>
          @endif
        @endforeach
      </tr>
      @endforeach
    </tbody>
    @if(!empty($totales))
    <tfoot>
      <tr class="total-row">
        @foreach($columnas as $i => [$campo, $etq, $tipo])
          @if(isset($totales[$campo]))
            <td class="td-right font-mono font-bold">{{ $fmt($totales[$campo], 'money') }}</td>
          @else
            <td class="text-xs font-semibold text-slate-600">{{ $i === 0 ? 'Total (' . count($filas) . ')' : '' }}</td>
          @endif
        @endforeach
      </tr>
    </tfoot>
    @endif
  </table>
</div>
@endif
