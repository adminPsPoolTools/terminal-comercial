{{-- Alta, consulta y edición de un gasto ($gasto = null → nuevo) --}}
@extends('layouts.app')
@php
  $nuevo  = $gasto === null;
  $codigo = $nuevo ? null : trim((string) $gasto->CODIGO);
  $pagado = ! $nuevo && ($gasto->PAGADO ?? 'N') === 'S';
  $fecha  = old('fecha', ! $nuevo && ! empty($gasto->FECHA) && strtotime($gasto->FECHA) ? date('Y-m-d', strtotime($gasto->FECHA)) : date('Y-m-d'));
  $importe = old('importe', ! $nuevo && isset($gasto->IMPORTE) ? number_format((float) $gasto->IMPORTE, 2, ',', '') : '');
  $imagenes = $nuevo ? [] : (array) ($gasto->imagenes ?? []);
@endphp
@section('title', $nuevo ? 'Nuevo gasto' : "Gasto $codigo")
@section('page-title', $nuevo ? 'Nuevo gasto' : "Gasto $codigo")

@section('content')
<div class="space-y-4 max-w-3xl">

  <x-cabecera-ficha :titulo="$nuevo ? 'Nuevo gasto' : 'Gasto ' . $codigo"
                    :subtitulo="$nuevo ? 'Registra un gasto y adjunta la foto del ticket.' : null"
                    :volver="route('gastos.index')">
    @unless($nuevo)<x-estado :texto="$pagado ? 'Pagado' : 'Pendiente de pago'" />@endunless
  </x-cabecera-ficha>

  @if(session('ok'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('ok') }}</div>
  @endif
  @if(session('error'))
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
      <ul class="list-disc pl-5 space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" action="{{ $nuevo ? route('gastos.store') : route('gastos.update', $codigo) }}"
        enctype="multipart/form-data" class="space-y-4" id="form-gasto">
    @csrf

    <div class="crm-card p-4 sm:p-5">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="form-label" for="fecha">Fecha <span class="text-red-500">*</span></label>
          <input id="fecha" type="date" name="fecha" class="form-input" value="{{ $fecha }}" max="{{ date('Y-m-d') }}" required>
        </div>
        <div>
          <label class="form-label" for="importe">Importe (€) <span class="text-red-500">*</span></label>
          <input id="importe" type="text" name="importe" class="form-input font-mono" value="{{ $importe }}"
                 inputmode="decimal" placeholder="0,00" pattern="\d{1,7}([.,]\d{1,2})?" required autocomplete="off">
        </div>
        <div>
          <label class="form-label" for="gasto">Tipo de gasto <span class="text-red-500">*</span></label>
          <select id="gasto" name="gasto" class="form-select" required>
            <option value="">— Elige —</option>
            @foreach($tiposGasto as $t)
              <option value="{{ $t->CODIGO }}" @selected(trim((string) old('gasto', $gasto->GASTO ?? '')) === trim((string) $t->CODIGO))>{{ $t->DESCRIPCION }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label" for="mediocobro">Medio de pago <span class="text-red-500">*</span></label>
          <select id="mediocobro" name="mediocobro" class="form-select" required>
            <option value="">— Elige —</option>
            @foreach($mediosCobro as $m)
              <option value="{{ $m->CODIGO }}" @selected(trim((string) old('mediocobro', $gasto->MEDIOCOBRO ?? '')) === trim((string) $m->CODIGO))>{{ $m->DESCRIPCION }}</option>
            @endforeach
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="form-label" for="comentario">Comentario</label>
          <textarea id="comentario" name="comentario" rows="3" maxlength="250" class="form-input"
                    placeholder="Cliente, motivo, kilómetros…">{{ old('comentario', $gasto->COMENTARIO ?? '') }}</textarea>
          <p class="mt-1 text-xs text-slate-400">Las tildes y la ñ se guardan sin acento (limitación de Gesplanet).</p>
        </div>
        @if($esAdmin)
          <div>
            <label class="form-label" for="pagado">Pagado</label>
            <select id="pagado" name="pagado" class="form-select">
              <option value="N" @selected(old('pagado', $pagado ? 'S' : 'N') === 'N')>No</option>
              <option value="S" @selected(old('pagado', $pagado ? 'S' : 'N') === 'S')>Sí</option>
            </select>
          </div>
        @endif
      </div>
    </div>

    {{-- Ticket --}}
    <div class="crm-card p-4 sm:p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-3">Ticket</h3>

      @if(count($imagenes))
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4">
          @foreach($imagenes as $img)
            <a href="{{ $img }}" target="_blank" rel="noopener" class="block aspect-[3/4] overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
              <img src="{{ $img }}" alt="Ticket del gasto {{ $codigo }}" loading="lazy" class="h-full w-full object-cover">
            </a>
          @endforeach
        </div>
      @elseif(! $nuevo)
        <p class="mb-3 text-sm text-slate-500">Este gasto no tiene ticket adjunto.</p>
      @endif

      <label for="ticket" class="flex min-h-[56px] cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-marca-200 bg-marca-50 px-4 py-3 text-sm font-semibold text-marca-700 hover:border-marca-500">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h3l2-3h8l2 3h3v13H3z"/><circle cx="12" cy="13" r="4"/></svg>
        <span id="ticket-texto">{{ count($imagenes) ? 'Añadir otra foto del ticket' : 'Hacer foto o elegir imagen del ticket' }}</span>
      </label>
      <input id="ticket" type="file" name="ticket" accept="image/*" capture="environment" class="sr-only">
      <img id="ticket-vista" alt="Vista previa del ticket" class="mt-3 hidden max-h-64 rounded-lg border border-slate-200">
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
      <a href="{{ route('gastos.index') }}" class="btn btn-secondary justify-center min-h-[44px]">Cancelar</a>
      <button type="submit" id="btn-guardar" class="btn btn-primary justify-center min-h-[44px] sm:min-w-[10rem]">
        {{ $nuevo ? 'Crear gasto' : 'Guardar cambios' }}
      </button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('ticket').addEventListener('change', function () {
  var f = this.files && this.files[0], img = document.getElementById('ticket-vista');
  if (!f) { img.classList.add('hidden'); return; }
  document.getElementById('ticket-texto').textContent = f.name;
  img.src = URL.createObjectURL(f); img.classList.remove('hidden');
});
document.getElementById('form-gasto').addEventListener('submit', function () {
  var b = document.getElementById('btn-guardar'); b.disabled = true; b.textContent = 'Guardando…';
});
</script>
@endpush
