@extends('layouts.app')
@section('title', 'Solicitud ' . $codigo)
@section('page-title', 'Solicitud de presupuesto ' . $codigo)

@section('content')
<div class="space-y-4 max-w-4xl">

  @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
      @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
  @endif

  @php
    // Desde la pestaña «Sol. Presup.» de la ficha del cliente se vuelve a ella; si no, al resumen de solicitudes
    $volver = ($desde ?? '') === 'cliente' && !empty($solicitud->CLIENTE)
      ? route('clientes.detalle', trim((string) $solicitud->CLIENTE)) . '#tab-solicitudes'
      : route('solicitudes.index');
  @endphp

  {{-- Cabecera --}}
  <div class="crm-card p-4 flex items-start gap-4">
    <div class="flex-1 min-w-0">
      <p class="text-xs text-slate-400 mb-0.5">Solicitud de presupuesto · <span class="font-mono font-semibold text-slate-600">{{ $codigo }}</span></p>
      <h1 class="font-head font-bold text-lg text-slate-900 leading-tight break-words">{{ $solicitud->DESCRIPCION ?? $solicitud->DESCRIPCION_DETALLADA ?? ($solicitud ? 'Solicitud ' . $codigo : 'Solicitud no encontrada') }}</h1>
      @if($solicitud)
      @if(!empty($solicitud->CLIENTE))
      <p class="text-sm text-slate-700 mt-1 break-words">
        Cliente: <a href="{{ route('clientes.detalle', $solicitud->CLIENTE) }}" class="font-semibold text-marca-700 hover:underline">
          <span class="font-mono">{{ $solicitud->CLIENTE }}</span>@if($clienteNombre) – {{ $clienteNombre }}@endif
        </a>
      </p>
      @endif
      <p class="text-xs text-slate-500 mt-1">
        Fecha: <strong>{{ $solicitud->FECHA ?? '—' }}</strong>
        @if(!empty($solicitud->HORA)) · Hora: <strong>{{ substr($solicitud->HORA, 0, 5) }}</strong> @endif
        @if(!empty($solicitud->DESC_CARACTER)) · Carácter: <strong>{{ $solicitud->DESC_CARACTER }}</strong> @endif
      </p>
      <p class="mt-2">
        @if($editable)
          <x-estado texto="Pendiente de presupuesto" color="yellow" />
        @else
          <x-estado texto="Presupuestada" color="green" />
        @endif
      </p>
      @endif
    </div>
    <a href="{{ $volver }}" class="btn btn-secondary btn-sm shrink-0">← Volver</a>
  </div>

  @if($solicitud)
  <form id="form-solicitud" method="POST" action="{{ route('solicitudes.actualizar', $codigo) }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if(($desde ?? '') === 'cliente')<input type="hidden" name="desde" value="cliente">@endif

    @if($editable)
      {{-- Sin presupuesto todavía: se puede editar --}}
      <p class="text-sm text-slate-500">Puedes modificar la solicitud mientras no tenga presupuesto hecho.</p>
      @include('solicitudes._campos', ['s' => $solicitud])
    @else
      {{-- Ya presupuestada: solo lectura --}}
      <div class="crm-card p-4 info-card">
        <h3>Datos de la solicitud</h3>
        <dl class="dl-compact text-sm">
          @foreach([
            ['Código',      $solicitud->CODIGO ?? $codigo],
            ['Carácter',    $solicitud->DESC_CARACTER ?? ''],
            ['Categoría',   $solicitud->DESCRIPCIONCATEGORIA ?? ''],
            ['Correo',      $solicitud->CORREO_PRESUPUESTO ?? ''],
            ['Presupuesto', $solicitud->PRESUPUESTO ?? ''],
            ['Comercial',   $solicitud->USUARIO_ALTA ?? ''],
            ['Expediente',  $expediente['codigo'] ?? ''],
          ] as [$l, $v]) @if($v)
          <div class="dl-row"><dt>{{ $l }}</dt>
            <dd class="min-w-0 break-words">
              @if($l === 'Presupuesto')
                <a href="{{ route('presupuestos.detalle', $v) }}" class="text-marca-700 hover:underline font-mono font-semibold">{{ $v }}</a>
              @elseif($l === 'Expediente')
                <a href="{{ route('expedientes.detalle', $v) }}" class="text-marca-700 hover:underline"><span class="font-mono font-semibold">{{ $v }}</span>@if(!empty($expediente['descripcion'])) · {{ $expediente['descripcion'] }}@endif</a>
              @else
                {{ $v }}
              @endif
            </dd>
          </div>
          @endif @endforeach
        </dl>
      </div>

      @php
        $textos = array_filter([
          'Descripción detallada' => $solicitud->DESCRIPCION_DETALLADA ?? '',
          'Comentario'            => $solicitud->COMENTARIO ?? '',
          'Texto plantilla'       => $solicitud->TEXTO_PLANTILLA ?? '',
        ]);
      @endphp
      @if(count($textos))
      <div class="crm-card p-4 info-card">
        <h3>Comentarios</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          @foreach($textos as $label => $texto)
          <div class="min-w-0">
            <p class="text-xs text-slate-400 font-medium uppercase tracking-wide mb-1">{{ $label }}</p>
            <p class="text-sm text-slate-700 whitespace-pre-line break-words">{{ $texto }}</p>
          </div>
          @endforeach
        </div>
      </div>
      @endif
    @endif

    @include('solicitudes._archivos', ['archivos' => $archivos])

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
      <a href="{{ $volver }}" class="btn btn-secondary justify-center min-h-[44px]">Cancelar</a>
      <button type="submit" id="btn-guardar" class="btn btn-primary justify-center min-h-[44px] sm:min-w-[10rem]">
        {{ $editable ? 'Guardar cambios' : 'Subir archivos' }}
      </button>
    </div>
  </form>
  @else
    <x-vacio>No se ha encontrado la solicitud {{ $codigo }}.</x-vacio>
  @endif

</div>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('form-solicitud');
  if (!form) return;
  form.addEventListener('submit', function () {
    var b = document.getElementById('btn-guardar'); b.disabled = true; b.textContent = 'Guardando…';
  });
})();
</script>
@endpush
