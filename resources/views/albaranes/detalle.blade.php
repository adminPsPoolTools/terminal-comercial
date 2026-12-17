@extends('layouts.app')
@section('title', 'Albarán ' . $codigo)
@section('page-title', 'Albarán ' . ($cabecera->CODIGO_TIQUET ?? $codigo))

@section('content')
<div class="space-y-4 max-w-5xl">

  {{-- Header --}}
  <div class="crm-card p-4 flex items-start gap-4">
    <div class="flex-1 min-w-0">
      <p class="text-xs text-slate-400 mb-0.5">Albarán · <span class="font-mono font-semibold text-slate-600">{{ $cabecera->CODIGO_TIQUET ?? $codigo }}</span></p>
      <h1 class="font-head font-bold text-lg text-slate-900 leading-tight">{{ $cabecera->TITULO ?? '—' }}</h1>
      <p class="text-xs text-slate-500 mt-1">
        Fecha: <strong>{{ $cabecera->FECHA ?? '—' }}</strong>
        @if(!empty($cabecera->PEDIDO) && (string) $cabecera->PEDIDO !== '0') · Pedido: <a href="{{ route('pedidos.detalle', $cabecera->PEDIDO) }}" class="text-marca-700 hover:underline font-semibold">{{ $cabecera->PEDIDO }}</a> @endif
        @if(!empty($cabecera->ESTADO)) · Estado: <span class="badge badge-blue text-xs">{{ $cabecera->ESTADO }}</span> @endif
      </p>
    </div>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('clientes.index') }}" class="btn btn-secondary btn-sm shrink-0">← Volver</a>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div class="crm-card p-4 info-card">
      <h3>Cliente</h3>
      <dl class="dl-compact">
        @foreach([
          ['Código',   $cabecera->CODIGO_CLIENTE ?? ''],
          ['Nombre',   $cabecera->DESCRIPCION_CLIENTE ?? ''],
          ['CIF',      $cabecera->CIF_CLIENTE ?? ''],
          ['Dirección',$cabecera->DIRECCION_CLIENTE ?? ''],
          ['CP/Pobl.', trim(($cabecera->CP_CLIENTE??'').' '.($cabecera->POBLACION_CLIENTE??''))],
          ['Provincia',$cabecera->PROVINCIA_CLIENTE ?? ''],
          ['Teléfono', $cabecera->TELEFONOFIJO_CLIENTE ?? ''],
          ['Email',    $cabecera->CORREO_CLIENTE ?? ''],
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
          ['Total c/IVA',number_format((float)($cabecera->IMPORTECONIVA??0),2,',','.').' €'],
        ] as [$l,$v]) @if($v)
        <div class="dl-row"><dt>{{ $l }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
        @endif @endforeach
      </dl>
      @if(!empty($cabecera->PRESUPUESTO))
        <p class="text-xs text-slate-400 mt-3">Presupuesto origen:
          <a href="{{ route('presupuestos.detalle', $cabecera->PRESUPUESTO) }}" class="text-marca-700 hover:underline font-mono font-semibold">{{ $cabecera->PRESUPUESTO }}</a>
        </p>
      @endif
      @if($cabecera->CODIGO_CLIENTE ?? false)
        <div class="mt-3 pt-3 border-t border-slate-100">
          <a href="{{ route('clientes.detalle', $cabecera->CODIGO_CLIENTE) }}" class="text-xs text-marca-700 hover:underline">Ver ficha del cliente →</a>
        </div>
      @endif
    </div>
  </div>

  {{-- Envío: agencia (Tipsa, Dachser…) y enlace de seguimiento (App\Support\Seguimiento) --}}
  @php
    $seg = $seguimiento ?? \App\Support\Seguimiento::de($cabecera, null, $codigo);
    [$agencia, $expedicion, $urlSeguimiento] = [$seg->agencia, $seg->expedicion, $seg->url];
    $bultos = (float) ($cabecera->NUMEROBULTOS ?? 0);
    $peso = (float) ($cabecera->PESOTOTAL ?? 0);
  @endphp
  @if($agencia !== '' || $expedicion !== '')
  <div class="crm-card p-4 info-card">
    <h3>Envío</h3>
    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
      <dl class="dl-compact flex-1 min-w-0">
        @foreach([
          ['Agencia',      $agencia],
          ['Nº expedición', $expedicion],
          ['Bultos',       $bultos > 0 ? rtrim(rtrim(number_format($bultos, 2, ',', '.'), '0'), ',') : ''],
          ['Peso',         $peso > 0 ? rtrim(rtrim(number_format($peso, 2, ',', '.'), '0'), ',') . ' kg' : ''],
        ] as [$l, $v]) @if($v !== '')
        <div class="dl-row"><dt>{{ $l }}</dt><dd class="min-w-0 break-words {{ $l === 'Nº expedición' ? 'font-mono font-semibold' : '' }}">{{ $v }}</dd></div>
        @endif @endforeach
      </dl>
      @if($urlSeguimiento)
        <a href="{{ $urlSeguimiento }}" @unless($seg->interno ?? false) target="_blank" rel="noopener noreferrer" @endunless
           class="btn btn-primary justify-center min-h-[44px] w-full sm:w-auto shrink-0">
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
          Seguimiento{{ $agencia !== '' ? ' ' . $agencia : '' }}
        </a>
      @elseif($seg->motivo)
        <p class="text-xs text-slate-400 sm:max-w-[16rem]">{{ $seg->motivo }}</p>
      @endif
    </div>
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
      <li class="px-4 py-3">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-mono text-xs font-semibold text-slate-500">{{ $lin->ARTICULO ?? '—' }}</p>
            <p class="text-sm text-slate-800 break-words">{{ $lin->DESCRIPCION ?? '—' }}</p>
            @if(!empty($lin->COMENTARIO))<p class="text-xs text-slate-400 mt-0.5 break-words">{{ $lin->COMENTARIO }}</p>@endif
          </div>
          <p class="shrink-0 font-mono text-sm font-semibold">{{ number_format((float)($lin->IMPORTE??0),2,',','.') }} €</p>
        </div>
        <p class="mt-1 text-xs text-slate-500">
          {{ number_format((float)($lin->CANTIDAD??0),2,',','.') }} × {{ number_format((float)($lin->PVP??0),2,',','.') }} €
          @if((float)($lin->DTO ?? 0)) · Dto. {{ $lin->DTO }}% @endif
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
          <th class="td-right">Cant.</th><th class="td-right">PVP</th>
          <th class="td-right">Dto.%</th><th class="td-right">Importe</th>
        </tr></thead>
        <tbody>
          @foreach($lineas as $lin)
          <tr>
            <td class="font-mono text-xs font-semibold">{{ $lin->ARTICULO ?? '—' }}</td>
            <td class="text-xs text-slate-700 !whitespace-normal min-w-[14rem]">
              {{ $lin->DESCRIPCION ?? '—' }}
              @if(!empty($lin->COMENTARIO))
                <p class="text-xs text-slate-400 mt-0.5">{{ $lin->COMENTARIO }}</p>
              @endif
            </td>
            <td class="td-right text-xs font-mono">{{ number_format((float)($lin->CANTIDAD??0),2,',','.') }}</td>
            <td class="td-right text-xs font-mono">{{ number_format((float)($lin->PVP??0),2,',','.').' €' }}</td>
            <td class="td-right text-xs">{{ $lin->DTO ?? 0 }}%</td>
            <td class="td-right text-xs font-mono font-semibold">{{ number_format((float)($lin->IMPORTE??0),2,',','.').' €' }}</td>
          </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr class="total-row">
            <td colspan="5" class="text-right text-xs text-slate-500 pr-4">Total</td>
            <td class="td-right font-mono font-bold text-sm">{{ number_format(array_sum(array_map(fn($l)=>(float)($l->IMPORTE??0),$lineas)),2,',','.').' €' }}</td>
          </tr>
        </tfoot>
      </table>
    </div>
    @endif
  </div>

</div>
@endsection
