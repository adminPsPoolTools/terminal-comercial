@extends('layouts.app')
@section('title', 'Pedido ' . $codigo)
@section('page-title', 'Pedido ' . ($cabecera->PED_CODIGO ?? $codigo))

@section('content')
<div class="space-y-4 max-w-5xl">

  {{-- Header --}}
  <div class="crm-card p-4 flex items-start gap-4">
    <div class="flex-1 min-w-0">
      <p class="text-xs text-slate-400 mb-0.5">Pedido · <span class="font-mono font-semibold text-slate-600">{{ $cabecera->PED_CODIGO ?? $codigo }}</span></p>
      <h1 class="font-head font-bold text-lg text-slate-900 leading-tight">{{ $cabecera->PED_TITULO ?? $cabecera->TITULO ?? '—' }}</h1>
      <p class="text-xs text-slate-500 mt-1">
        Fecha: <strong>{{ $cabecera->PED_FECHA ?? '—' }}</strong>
        @if(!empty($cabecera->FECHASERVIR)) · A servir: <strong>{{ $cabecera->FECHASERVIR }}</strong> @endif
        @if(!empty($cabecera->PRESUPUESTO)) · Presupuesto: <a href="{{ route('presupuestos.detalle', $cabecera->PRESUPUESTO) }}" class="text-marca-700 hover:underline font-semibold">{{ $cabecera->PRESUPUESTO }}</a> @endif
        @if(count($albaranes ?? [])) · {{ count($albaranes) > 1 ? 'Albaranes' : 'Albarán' }}:
          @foreach($albaranes as $a)<a href="{{ route('albaranes.detalle', $a->codigo) }}" class="text-marca-700 hover:underline font-semibold">{{ $a->codigo }}</a>@if(!$loop->last), @endif @endforeach
        @endif
      </p>
    </div>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('pedidos.index') }}" class="btn btn-secondary btn-sm shrink-0">← Volver</a>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div class="crm-card p-4 info-card">
      <h3>Cliente</h3>
      <dl class="dl-compact">
        @foreach([
          ['Código',   $cabecera->CLI_CODIGO ?? ''],
          ['Nombre',   $cabecera->CLI_DESCRIPCION ?? ''],
          ['CIF',      $cabecera->CLI_CIF ?? ''],
          ['Dirección',$cabecera->CLI_DIRECCION ?? ''],
          ['CP/Pobl.', trim(($cabecera->CLI_CP??'').' '.($cabecera->CLI_POBLACION??''))],
          ['Provincia',$cabecera->CLI_PROVINCIA ?? ''],
          ['Teléfono', $cabecera->CLI_TELEFONOFIJO ?? ''],
        ] as [$l,$v]) @if($v)
        <div class="dl-row"><dt>{{ $l }}</dt><dd>{{ $v }}</dd></div>
        @endif @endforeach
      </dl>
    </div>

    <div class="crm-card p-4 info-card">
      <h3>Importes</h3>
      <dl class="dl-compact">
        @foreach([
          ['Base imp.',  number_format((float)($cabecera->BASEIMPONIBLE??0),2,',','.').' €'],
          ['Dto.',       (float)($cabecera->PDTO ?? 0) > 0 ? number_format((float)$cabecera->PDTO,2,',','.').' % ('.number_format((float)($cabecera->IMPORTEDTO??0),2,',','.').' €)' : ''],
          ['IVA',        isset($cabecera->IVA) ? number_format((float)$cabecera->IVA,0,',','.').' %' : ''],
          ['Total',      number_format((float)($cabecera->TOTAL??0),2,',','.').' €'],
        ] as [$l,$v]) @if($v && $v !== '—')
        <div class="dl-row"><dt>{{ $l }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
        @endif @endforeach
      </dl>
      @if($cabecera->CLI_CODIGO ?? false)
        <div class="mt-3 pt-3 border-t border-slate-100">
          <a href="{{ route('clientes.detalle', $cabecera->CLI_CODIGO) }}" class="text-xs text-marca-700 hover:underline">Ver ficha del cliente →</a>
        </div>
      @endif
    </div>
  </div>

  {{-- Albaranes del pedido con su envío --}}
  @if(count($albaranes ?? []))
  <div class="crm-card p-4 info-card">
    <h3>Albaranes y envíos</h3>
    <ul class="divide-y divide-slate-100">
      @foreach($albaranes as $a)
      @php $s = $a->seguimiento; @endphp
      <li class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="flex-1 min-w-0 text-sm">
          <a href="{{ route('albaranes.detalle', $a->codigo) }}" class="font-mono font-semibold text-marca-700 hover:underline">Albarán {{ $a->codigo }}</a>
          @if($a->fecha)<span class="text-xs text-slate-500"> · {{ $a->fecha }}</span>@endif
          @if($a->importe !== null)<span class="text-xs text-slate-500"> · {{ number_format((float) $a->importe, 2, ',', '.') }} €</span>@endif
          <p class="text-xs text-slate-500 mt-0.5 break-words">
            @if($s->agencia){{ $s->agencia }}@endif
            @if($s->expedicion) · Exp. <span class="font-mono">{{ $s->expedicion }}</span>@endif
            @if(!$s->url && $s->motivo)<span class="block text-slate-400">{{ $s->motivo }}</span>@endif
          </p>
        </div>
        @if($s->url)
          <a href="{{ $s->url }}" @unless($s->interno ?? false) target="_blank" rel="noopener noreferrer" @endunless class="btn btn-secondary justify-center min-h-[40px] w-full sm:w-auto shrink-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
            Seguimiento{{ $s->agencia ? ' ' . $s->agencia : '' }}
          </a>
        @endif
      </li>
      @endforeach
    </ul>
  </div>
  @endif

  {{-- Líneas --}}
  <div class="crm-card">
    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-head font-semibold text-sm text-slate-800">Líneas</h3>
      <span class="text-xs text-slate-400">{{ count($lineas) }} artículo(s)</span>
    </div>
    @if(empty($lineas))
      <div class="empty-state">Sin líneas.</div>
    @else
    {{-- Móvil: una tarjeta por línea --}}
    <ul class="md:hidden divide-y divide-slate-100">
      @foreach($lineas as $lin)
      @php $cant = (float)($lin->CANTIDAD ?? 0); $serv = (float)($lin->CANTIDAD_SERVIDA ?? 0); @endphp
      <li class="px-4 py-3">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-mono text-xs font-semibold text-slate-500">{{ $lin->ARTICULO ?? '—' }}</p>
            <p class="text-sm text-slate-800 break-words">{{ $lin->DESCRIPCION ?? '—' }}</p>
          </div>
          <p class="shrink-0 font-mono text-sm font-semibold">{{ number_format((float)($lin->IMPORTE??0),2,',','.') }} €</p>
        </div>
        <p class="mt-1 text-xs text-slate-500">
          {{ number_format($cant,2,',','.') }} × {{ number_format((float)($lin->PVP??0),2,',','.') }} €
          @if((float)($lin->DTO ?? 0)) · Dto. {{ $lin->DTO }}% @endif
          · <span class="{{ $cant > 0 && $serv >= $cant ? 'text-green-700' : ($serv > 0 ? 'text-amber-700' : '') }}">Servida {{ number_format($serv,2,',','.') }}</span>
        </p>
      </li>
      @endforeach
      <li data-fija class="flex justify-between px-4 py-3 bg-slate-50 text-sm"><span class="text-slate-500">Total</span>
        <span class="font-mono font-bold">{{ number_format(array_sum(array_map(fn($l)=>(float)($l->IMPORTE??0),$lineas)),2,',','.') }} €</span></li>
    </ul>

    <div class="hidden md:block table-wrapper">
      <table class="crm-table">
        <thead><tr>
          <th>Artículo</th><th>Descripción</th>
          <th class="td-right">Cant.</th><th class="td-right">Servida</th>
          <th class="td-right">PVP</th><th class="td-right">Dto.%</th><th class="td-right">Importe</th>
        </tr></thead>
        <tbody>
          @foreach($lineas as $lin)
          <tr>
            <td class="font-mono text-xs font-semibold">{{ $lin->ARTICULO ?? '—' }}</td>
            <td class="text-xs text-slate-700 !whitespace-normal min-w-[14rem]">{{ $lin->DESCRIPCION ?? '—' }}</td>
            <td class="td-right text-xs font-mono">{{ number_format((float)($lin->CANTIDAD??0),2,',','.') }}</td>
            <td class="td-right text-xs font-mono">{{ number_format((float)($lin->CANTIDAD_SERVIDA ?? 0),2,',','.') }}</td>
            <td class="td-right text-xs font-mono">{{ number_format((float)($lin->PVP??0),2,',','.').' €' }}</td>
            <td class="td-right text-xs">{{ $lin->DTO ?? 0 }}%</td>
            <td class="td-right text-xs font-mono font-semibold">{{ number_format((float)($lin->IMPORTE??0),2,',','.').' €' }}</td>
          </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr class="total-row">
            <td colspan="6" class="text-right text-xs text-slate-500 pr-4">Total</td>
            <td class="td-right font-mono font-bold text-sm">{{ number_format(array_sum(array_map(fn($l)=>(float)($l->IMPORTE??0),$lineas)),2,',','.').' €' }}</td>
          </tr>
        </tfoot>
      </table>
    </div>
    @endif
  </div>

</div>
@endsection
