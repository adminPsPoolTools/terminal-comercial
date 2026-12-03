{{-- Alta, consulta y edición de un gasto ($gasto = null → nuevo) --}}
@extends('layouts.app')
@php
  $nuevo  = $gasto === null;
  $codigo = $nuevo ? null : trim((string) $gasto->CODIGO);
  $pagado = ! $nuevo && ($gasto->PAGADO ?? 'N') === 'S';
  $fecha  = old('fecha', ! $nuevo && ! empty($gasto->FECHA) && strtotime($gasto->FECHA) ? date('Y-m-d', strtotime($gasto->FECHA)) : date('Y-m-d'));
  $importe = old('importe', ! $nuevo && isset($gasto->IMPORTE) ? number_format((float) $gasto->IMPORTE, 2, ',', '') : '');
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
        {{-- Pagado: check. Solo administración puede cambiarlo; el comercial lo ve sin poder tocarlo. --}}
        @php $marcado = old('pagado', $pagado ? 'S' : 'N') === 'S'; @endphp
        <div class="sm:col-span-2">
          @if($esAdmin)<input type="hidden" name="pagado" value="N">@endif
          <label for="pagado"
                 class="flex min-h-[52px] items-center gap-3 rounded-lg border-2 px-4 py-3 transition-colors
                        {{ $esAdmin ? 'cursor-pointer' : 'cursor-not-allowed opacity-70' }}
                        has-[:checked]:border-green-500 has-[:checked]:bg-green-50 border-slate-200 bg-white">
            <input id="pagado" type="checkbox" name="pagado" value="S" @checked($marcado) @disabled(! $esAdmin)
                   class="h-6 w-6 shrink-0 rounded accent-green-600">
            <span class="flex-1 min-w-0">
              <span class="block font-head text-sm font-bold uppercase tracking-wide text-slate-800">Pagado</span>
              <span class="block text-xs text-slate-500">{{ $esAdmin ? 'Márcalo cuando el gasto se haya abonado al comercial.' : 'Lo marca administración cuando el gasto se abona.' }}</span>
            </span>
          </label>
        </div>
      </div>
    </div>

    {{-- Ticket --}}
    <div class="crm-card p-4 sm:p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-3">Ticket y archivos</h3>

      @if(count($archivos))
        {{-- Fotos: miniatura pequeña con la imagen entera dentro del cuadro. Resto: botón. --}}
        <div class="mb-4 flex flex-wrap items-start gap-3">
          @foreach($archivos as $a)
            @if($a->esImagen)
              <a href="{{ $a->url }}" target="_blank" rel="noopener" title="Abrir {{ $a->nombre }}"
                 class="flex h-24 w-24 sm:h-28 sm:w-28 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1 hover:border-marca-500">
                <img src="{{ $a->url }}" alt="Ticket {{ $a->nombre }}" loading="lazy" decoding="async"
                     class="max-h-full max-w-full object-contain">
              </a>
            @else
              <a href="{{ $a->url }}" target="_blank" rel="noopener" title="Abrir {{ $a->nombre }}"
                 class="flex h-24 w-24 sm:h-28 sm:w-28 flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white p-2 text-center hover:border-marca-500 hover:bg-marca-50">
                <svg class="h-8 w-8 {{ $a->extension === 'pdf' ? 'text-red-600' : 'text-marca-700' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5"/></svg>
                <span class="text-xs font-semibold text-slate-700">Archivo {{ strtoupper($a->extension ?: '') }}</span>
              </a>
            @endif
          @endforeach
        </div>
      @elseif(! $nuevo)
        <p class="mb-3 text-sm text-slate-500">Este gasto no tiene ticket adjunto.</p>
      @endif

      <label for="ticket" class="flex min-h-[56px] cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-marca-200 bg-marca-50 px-4 py-3 text-sm font-semibold text-marca-700 hover:border-marca-500">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h3l2-3h8l2 3h3v13H3z"/><circle cx="12" cy="13" r="4"/></svg>
        <span id="ticket-texto" class="min-w-0 truncate">{{ count($archivos) ? 'Añadir otra foto o archivo' : 'Hacer foto o adjuntar archivo (PDF…)' }}</span>
      </label>
      {{-- Sin "capture": así el móvil ofrece cámara, galería y archivos --}}
      <input id="ticket" type="file" name="ticket" class="sr-only"
             accept="image/*,application/pdf,.pdf,.doc,.docx,.xls,.xlsx,.odt,.ods,.txt">
      <div id="ticket-vista" class="mt-3 hidden h-24 w-24 sm:h-28 sm:w-28 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1"></div>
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
  var f = this.files && this.files[0], caja = document.getElementById('ticket-vista');
  caja.innerHTML = '';
  if (!f) { caja.classList.add('hidden'); caja.classList.remove('flex'); return; }
  document.getElementById('ticket-texto').textContent = f.name;
  if (/^image\/(jpeg|png|gif|webp|bmp)$/.test(f.type)) {
    var img = document.createElement('img');
    img.src = URL.createObjectURL(f); img.alt = 'Vista previa'; img.className = 'max-h-full max-w-full object-contain';
    caja.appendChild(img);
  } else {
    var ext = (f.name.split('.').pop() || '').toUpperCase();
    var t = document.createElement('span');
    t.className = 'text-xs font-semibold text-slate-700 text-center'; t.textContent = 'Archivo ' + ext;
    caja.appendChild(t);
  }
  caja.classList.remove('hidden'); caja.classList.add('flex');
});
document.getElementById('form-gasto').addEventListener('submit', function () {
  var b = document.getElementById('btn-guardar'); b.disabled = true; b.textContent = 'Guardando…';
});
</script>
@endpush
