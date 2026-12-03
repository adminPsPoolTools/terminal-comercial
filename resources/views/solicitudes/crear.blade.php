@extends('layouts.app')
@section('title', 'Nueva solicitud de presupuesto')
@section('page-title', 'Nueva solicitud de presupuesto')

@section('content')
<div class="space-y-4 max-w-3xl">

  @if(session('error'))
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm font-medium">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm">
      @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
    </div>
  @endif

  <div class="crm-card p-4 flex items-start gap-4">
    <p class="flex-1 min-w-0 text-sm text-slate-500">Rellena los datos de la nueva solicitud de presupuesto.</p>
    @if($cliente)
      <a href="{{ route('clientes.detalle', $cliente) }}" class="btn btn-secondary btn-sm shrink-0">← Volver</a>
    @endif
  </div>

  <form id="form-solicitud" method="POST" action="{{ route('solicitudes.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    <input type="hidden" name="cliente" value="{{ $cliente }}">

    @include('solicitudes._campos', ['s' => null])
    @include('solicitudes._archivos', ['archivos' => []])

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
      @if($cliente)
        <a href="{{ route('clientes.detalle', $cliente) }}" class="btn btn-secondary justify-center min-h-[44px]">Cancelar</a>
      @endif
      <button type="submit" id="btn-guardar" class="btn btn-primary justify-center min-h-[44px] sm:min-w-[10rem]">Guardar solicitud</button>
    </div>
  </form>

</div>
@endsection

@push('scripts')
<script>
document.getElementById('form-solicitud').addEventListener('submit', function () {
  var b = document.getElementById('btn-guardar'); b.disabled = true; b.textContent = 'Guardando…';
});
</script>
@endpush
