@extends('layouts.app')
@section('title', 'Seguimiento albarán ' . $codigo)
@section('page-title', 'Seguimiento Dachser · Albarán ' . $codigo)

@section('content')
<div class="space-y-4 max-w-4xl">

  {{-- Cabecera: estado actual --}}
  <div class="crm-card p-4 flex items-start gap-4">
    <div class="flex-1 min-w-0">
      <p class="text-xs text-slate-400 mb-0.5">Seguimiento Dachser · Albarán
        <a href="{{ route('albaranes.detalle', $codigo) }}" class="font-mono font-semibold text-marca-700 hover:underline">{{ $codigo }}</a></p>
      <h1 class="font-head font-bold text-lg text-slate-900 leading-tight break-words">
        {{ $cabecera->DESCRIPCION_CLIENTE ?? 'Envío ' . $codigo }}
      </h1>
      @if(empty($envio->error) && $envio->actual)
        <p class="mt-2 flex flex-wrap items-center gap-2">
          <x-estado :texto="$envio->actual->texto" :color="$envio->actual->color" />
          <span class="text-xs text-slate-500">Última actualización: <strong>{{ $envio->actual->fecha }}</strong></span>
        </p>
      @endif
    </div>
    <a href="{{ route('albaranes.detalle', $codigo) }}" class="btn btn-secondary btn-sm shrink-0">← Albarán</a>
  </div>

  @if(!empty($envio->error))
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $envio->error }}</div>
  @else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="crm-card p-4 info-card">
        <h3>Envío</h3>
        <dl class="dl-compact">
          @foreach([
            ['Nº expedición', $envio->expedicion],
            ['Fecha de envío', $envio->fechaEnvio],
            ['Peso', $envio->peso],
            ['Referencia', $envio->referencia],
            ['SSCC', $envio->sscc],
          ] as [$l, $v]) @if($v !== '')
          <div class="dl-row"><dt>{{ $l }}</dt><dd class="min-w-0 break-words {{ in_array($l, ['Nº expedición', 'SSCC']) ? 'font-mono' : '' }}">{{ $v }}</dd></div>
          @endif @endforeach
        </dl>
      </div>

      <div class="crm-card p-4 info-card">
        <h3>Direcciones</h3>
        <div class="space-y-3 text-sm">
          @foreach(['Remitente' => $envio->remitente, 'Destinatario' => $envio->destino] as $titulo => $d)
            @if($d->nombre || $d->calle || $d->poblacion)
            <div class="min-w-0">
              <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $titulo }}</p>
              <p class="font-semibold text-slate-800 break-words">{{ $d->nombre }}</p>
              @if($d->calle)<p class="text-slate-600 break-words">{{ $d->calle }}</p>@endif
              @if($d->poblacion)<p class="text-slate-600">{{ $d->poblacion }}</p>@endif
            </div>
            @endif
          @endforeach
        </div>
      </div>
    </div>

    {{-- Historial: el más reciente arriba --}}
    <div class="crm-card p-4 info-card">
      <h3>Historial</h3>
      @if(count($envio->estados))
        <ol class="relative ml-2 border-l-2 border-slate-200">
          @foreach($envio->estados as $e)
          <li class="relative pl-5 pb-5 last:pb-0">
            <span class="absolute -left-[9px] top-1 h-4 w-4 rounded-full border-2 border-white {{ $e->codigo === 'Z' ? 'bg-green-500' : ($e->codigo === 'B' ? 'bg-red-500' : ($loop->first ? 'bg-marca-500' : 'bg-slate-300')) }}"></span>
            <p class="text-sm font-semibold text-slate-900">{{ $e->texto }}</p>
            <p class="text-xs text-slate-500">{{ $e->fecha }}</p>
            @if($e->notas)<p class="mt-1 text-sm text-slate-600 break-words">{{ $e->notas }}</p>@endif
          </li>
          @endforeach
        </ol>
      @else
        <x-vacio>Sin estados disponibles todavía.</x-vacio>
      @endif
    </div>

    <p class="text-center text-xs text-slate-400">Información de seguimiento proporcionada por Dachser. Se actualiza cada 10 minutos.</p>
  @endif

</div>
@endsection
