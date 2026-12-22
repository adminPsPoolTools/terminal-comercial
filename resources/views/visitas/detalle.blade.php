@extends('layouts.app')
@section('title', 'Visita ' . $codigo)
@section('page-title', 'Visita comercial ' . $codigo)

@section('content')
<div class="space-y-4 max-w-4xl">

  @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
  @endif

  @php
    // Desde la pestaña «Visitas» de la ficha del cliente se vuelve a ella; si no, al resumen de visitas
    $volver = $desde === 'cliente' && $cliente !== ''
      ? route('clientes.detalle', $cliente) . '#tab-visitas'
      : (str_contains(url()->previous(), '/expedientes/') ? url()->previous() : route('visitas.index'));   // desde un expediente, al expediente
  @endphp

  {{-- Cabecera: el cliente arriba --}}
  <div class="crm-card p-4 flex items-start gap-4">
    <div class="flex-1 min-w-0">
      <p class="text-xs text-slate-400 mb-0.5">Visita comercial · <span class="font-mono font-semibold text-slate-600">{{ $codigo }}</span></p>
      <h1 class="font-head font-bold text-lg text-slate-900 leading-tight break-words">
        @if($cliente !== '')
          <a href="{{ route('clientes.detalle', $cliente) }}" class="hover:text-marca-700 hover:underline">{{ $clienteNombre ?: 'Cliente ' . $cliente }}</a>
        @else
          Sin cliente
        @endif
      </h1>
      <p class="text-xs text-slate-500 mt-1">
        @if($cliente !== '')Cliente <span class="font-mono">{{ $cliente }}</span> · @endif
        Fecha: <strong>{{ $visita->FECHA ?? '—' }}</strong>
        @if(!empty($visita->HORA)) · Hora: <strong>{{ substr($visita->HORA, 0, 5) }}</strong> @endif
        @if($tipo) · {{ $tipo }} @endif
      </p>
      @if($motivo)<p class="text-sm text-slate-700 mt-1 break-words">Motivo: <strong>{{ $motivo }}</strong></p>@endif
    </div>
    <div class="flex flex-col sm:flex-row gap-2 shrink-0">
      @if($editable)
        <a href="{{ route('visitas.editar', array_filter(['codigo' => $codigo, 'desde' => $desde ?: null])) }}" class="btn btn-primary btn-sm justify-center">Modificar</a>
      @endif
      <a href="{{ $volver }}" class="btn btn-secondary btn-sm justify-center">← Volver</a>
    </div>
  </div>

  {{-- Datos visita --}}
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

    <div class="crm-card p-4 info-card">
      <h3>Datos de la visita</h3>
      <dl class="dl-compact">
        @foreach([
          ['Tipo',      $tipo],
          ['Motivo',    $motivo],
          ['Contacto',  $visita->CONTACTO ?? ''],
          ['Proyecto',  $visita->PROYECTO ?? ''],
          ['Expediente',$visita->EXPEDIENTE ?? ''],
        ] as [$l,$v]) @if($v)
        <div class="dl-row"><dt>{{ $l }}</dt><dd>{{ $v }}</dd></div>
        @endif @endforeach
      </dl>
    </div>

    <div class="crm-card p-4 info-card">
      <h3>Acciones y asuntos</h3>
      @if(!empty($acciones))
        <p class="text-xs text-slate-400 font-medium uppercase tracking-wide mb-1">Acciones</p>
        <div class="flex flex-wrap gap-1 mb-3">
          @foreach($acciones as $a)
            <span class="badge badge-blue">{{ $a->DESCRIPCION_ACCION ?? $a->ACCION ?? '—' }}</span>
          @endforeach
        </div>
      @endif
      @if(!empty($asuntos))
        <p class="text-xs text-slate-400 font-medium uppercase tracking-wide mb-1">Asuntos</p>
        <div class="flex flex-wrap gap-1">
          @foreach($asuntos as $s)
            <span class="badge badge-gray">{{ $s->DESCRIPCION_ASUNTO ?? $s->ASUNTO ?? '—' }}</span>
          @endforeach
        </div>
      @endif
      @if(empty($acciones) && empty($asuntos))
        <p class="text-xs text-slate-400">Sin acciones ni asuntos registrados.</p>
      @endif
    </div>
  </div>

  {{-- Comentarios --}}
  @php
    $comentarios = array_filter([
      'Comentario'        => $visita->COMENTARIO ?? '',
      'Comentario motivo' => $visita->COMENTARIO_MOTIVO ?? '',
    ]);
  @endphp
  @if(count($comentarios))
  <div class="crm-card p-4 info-card">
    <h3>Comentarios</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      @foreach($comentarios as $label => $texto)
      <div>
        <p class="text-xs text-slate-400 font-medium uppercase tracking-wide mb-1">{{ $label }}</p>
        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $texto }}</p>
      </div>
      @endforeach
    </div>
  </div>
  @endif

</div>
@endsection
