@extends('layouts.app')
@section('title', 'Nuevo Cliente')
@section('page-title', 'Nuevo Cliente')

@section('content')
<div class="max-w-4xl space-y-5">

  {{-- Header --}}
  <div class="crm-card p-4 flex items-center justify-between">
    <h1 class="font-head font-bold text-lg text-slate-900">Nuevo Cliente</h1>
    <a href="{{ route('clientes.index') }}" class="btn btn-secondary btn-sm">← Volver</a>
  </div>

  @if(session('error'))
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm">{{ session('error') }}</div>
  @endif

  @if($errors->any())
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm">
      <p class="font-medium">Revisa estos datos antes de guardar:</p>
      <ul class="mt-1 list-disc pl-5 space-y-0.5">@foreach($errors->all() as $e)<li class="break-words">{{ $e }}</li>@endforeach</ul>
    </div>
  @endif
  <p class="text-xs text-slate-500">Los campos con <span class="text-red-500">*</span> son obligatorios, y también el horario del cliente (al final del formulario).</p>

  <form method="POST" action="{{ route('clientes.store') }}" class="space-y-5">
    @csrf
    {{-- Identificador del alta: si el formulario llega dos veces (doble clic, recarga…) solo se crea un cliente --}}
    <input type="hidden" name="_alta" value="{{ old('_alta', (string) \Illuminate\Support\Str::uuid()) }}">

    {{-- Datos principales --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Datos principales</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div class="sm:col-span-2">
          <label class="form-label">Nombre / Razón social <span class="text-red-500">*</span></label>
          <input type="text" name="descripcion" value="{{ old('descripcion') }}" class="form-input @error('descripcion') border-red-400 @enderror" required>
          @error('descripcion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">CIF / NIF</label>
          <input type="text" name="cif" id="cli-cif" value="{{ old('cif') }}" autocomplete="off"
                 class="form-input @error('cif') border-red-400 @enderror">
          <p id="cli-cif-aviso" class="text-red-600 text-xs mt-1 break-words {{ $errors->has('cif') ? '' : 'hidden' }}">{{ $errors->first('cif') }}</p>
        </div>

        <div>
          <label class="form-label">Alias</label>
          <input type="text" name="alias" value="{{ old('alias') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Categoría <span class="text-red-500">*</span></label>
          <select name="categoria" class="form-select @error('categoria') border-red-400 @enderror" required>
            <option value="">— Seleccionar —</option>
            @foreach($categorias as $c)
              <option value="{{ $c->CODIGO }}" {{ old('categoria') == $c->CODIGO ? 'selected' : '' }}>{{ $c->DESCRIPCIONCATEGORIA }}</option>
            @endforeach
          </select>
          @error('categoria')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Tipo de cliente</label>
          <select name="tipocliente" class="form-select">
            <option value="">— Seleccionar —</option>
            @foreach($tipos as $t)
              <option value="{{ $t->CODIGO }}" {{ old('tipocliente') == $t->CODIGO ? 'selected' : '' }}>{{ $t->DESCRIPCION }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="form-label">Contacto</label>
          <input type="text" name="contacto" value="{{ old('contacto') }}" class="form-input" placeholder="Nombre del contacto">
        </div>

        <div>
          <label class="form-label">Tipo fiscal</label>
          <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1.5">
            @foreach(['N' => 'Nacional', 'I' => 'Intracomunitario', 'E' => 'Extracomunitario'] as $val => $lbl)
            <label class="flex min-h-[40px] items-center gap-1.5 text-sm text-slate-700 cursor-pointer lg:min-h-0">
              <input type="radio" name="es_extracomunitario" value="{{ $val }}" {{ old('es_extracomunitario', 'N') === $val ? 'checked' : '' }} class="accent-marca-700">
              {{ $lbl }}
            </label>
            @endforeach
          </div>
        </div>

      </div>
    </div>

    {{-- Dirección --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Dirección</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div class="sm:col-span-2">
          <label class="form-label">Dirección <span class="text-red-500">*</span></label>
          <input type="text" name="direccion" value="{{ old('direccion') }}" class="form-input @error('direccion') border-red-400 @enderror" required>
          @error('direccion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">CP <span class="text-red-500">*</span></label>
          <input type="text" name="cp" value="{{ old('cp') }}" class="form-input @error('cp') border-red-400 @enderror" required>
          @error('cp')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Población <span class="text-red-500">*</span></label>
          <input type="text" name="poblacion" value="{{ old('poblacion') }}" class="form-input @error('poblacion') border-red-400 @enderror" required>
          @error('poblacion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Provincia <span class="text-red-500">*</span></label>
          <select name="provincia" class="form-select @error('provincia') border-red-400 @enderror" required>
            <option value="">— Seleccionar —</option>
            @foreach($provincias as $p)
              <option value="{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}" {{ old('provincia') == ($p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO) ? 'selected' : '' }}>
                {{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}
              </option>
            @endforeach
          </select>
          @error('provincia')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Comarca</label>
          <input type="text" name="comarca" value="{{ old('comarca') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">País <span class="text-red-500">*</span></label>
          <input type="text" name="pais" value="{{ old('pais', 'ESPAÑA') }}" class="form-input @error('pais') border-red-400 @enderror" required>
          @error('pais')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Ap. Correos</label>
          <input type="text" name="apcorreos" value="{{ old('apcorreos') }}" class="form-input">
        </div>

      </div>
    </div>

    {{-- Contacto --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Contacto</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div>
          <label class="form-label">Teléfono fijo <span class="text-red-500">*</span></label>
          <input type="tel" name="telefonofijo" value="{{ old('telefonofijo') }}" class="form-input @error('telefonofijo') border-red-400 @enderror" required>
          @error('telefonofijo')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Móvil</label>
          <input type="tel" name="telefonomovil" value="{{ old('telefonomovil') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Fax</label>
          <input type="tel" name="fax" value="{{ old('fax') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Email <span class="text-red-500">*</span></label>
          <input type="email" name="correo" value="{{ old('correo') }}" class="form-input @error('correo') border-red-400 @enderror" required>
          @error('correo')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="sm:col-span-2">
          <label class="form-label">Web</label>
          <input type="text" name="web" value="{{ old('web') }}" class="form-input" placeholder="https://...">
        </div>

      </div>
    </div>

    {{-- Dirección de envío: plegada; se abre sola si ya traía datos (p. ej. al volver con un error) --}}
    @php $hayEnvio = collect(['direccionenviomercancia','cpenviomercancia','poblacionenviomercancia','provinciaenviomercancia','telefonofijoenviomercancia','telefonomovilenviomercancia','faxenviomercancia','correoenviomercancia'])->contains(fn ($c) => filled(old($c))); @endphp
    <details class="crm-card group" {{ $hayEnvio ? 'open' : '' }}>
      <summary class="flex min-h-[48px] cursor-pointer list-none items-center justify-between gap-3 p-5 [&::-webkit-details-marker]:hidden">
        <span class="min-w-0">
          <span class="block font-head font-semibold text-xs text-slate-400 uppercase tracking-wide">Dirección de envío (opcional)</span>
          <span class="block text-xs text-slate-500 mt-1 group-open:hidden">Solo si la mercancía se envía a otra dirección. Pulsa para rellenarla.</span>
        </span>
        <svg class="h-5 w-5 shrink-0 text-slate-400 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.39a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
      </summary>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 px-5 pb-5 pt-4 border-t border-slate-100">

        <div class="sm:col-span-2">
          <label class="form-label">Dirección</label>
          <input type="text" name="direccionenviomercancia" value="{{ old('direccionenviomercancia') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">CP</label>
          <input type="text" name="cpenviomercancia" value="{{ old('cpenviomercancia') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Población</label>
          <input type="text" name="poblacionenviomercancia" value="{{ old('poblacionenviomercancia') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Provincia</label>
          <select name="provinciaenviomercancia" class="form-select">
            <option value="">— Seleccionar —</option>
            @foreach($provincias as $p)
              <option value="{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}" {{ old('provinciaenviomercancia') == ($p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO) ? 'selected' : '' }}>
                {{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="form-label">Teléfono</label>
          <input type="tel" name="telefonofijoenviomercancia" value="{{ old('telefonofijoenviomercancia') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Móvil</label>
          <input type="tel" name="telefonomovilenviomercancia" value="{{ old('telefonomovilenviomercancia') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Fax</label>
          <input type="tel" name="faxenviomercancia" value="{{ old('faxenviomercancia') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Email</label>
          <input type="email" name="correoenviomercancia" value="{{ old('correoenviomercancia') }}" class="form-input">
        </div>

      </div>
    </details>

    {{-- Comentarios --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Comentarios</h3>
      <div class="space-y-4">

        <div>
          <label class="form-label">Comentario comercial</label>
          <textarea name="comentario_comercial_cliente" rows="3" class="form-input">{{ old('comentario_comercial_cliente') }}</textarea>
        </div>

        <div>
          <label class="form-label">Alerta comercial</label>
          <textarea name="comentario_alerta_comercial" rows="2" class="form-input" placeholder="Este texto aparecerá como alerta en la ficha del cliente">{{ old('comentario_alerta_comercial') }}</textarea>
        </div>

        <div>
          <label class="form-label">Observaciones</label>
          <textarea name="libre10_cliente" rows="2" class="form-input">{{ old('libre10_cliente') }}</textarea>
        </div>

      </div>
    </div>

    {{-- Temporadas y horarios --}}
    @include('clientes._temporadas', ['temporadas' => [], 'obligatorio' => true])

    {{-- Acciones --}}
    <div class="flex items-center justify-end gap-3 pb-4">
      <a href="{{ route('clientes.index') }}" class="btn btn-secondary">Cancelar</a>
      <button type="submit" id="cli-guardar" class="btn btn-primary">Guardar cliente</button>
    </div>

  </form>
</div>
@endsection

@push('scripts')
<script>
// Aviso de CIF repetido mientras se escribe (el servidor lo vuelve a comprobar al guardar)
$(function () {
  var $cif = $('#cli-cif'), $aviso = $('#cli-cif-aviso'), $btn = $('#cli-guardar'), ultimo = null, espera, peticion;
  function normal(v) { return (v || '').toUpperCase().replace(/[^A-Z0-9]/g, ''); }
  function mostrar(texto) {
    $aviso.text(texto || '').toggleClass('hidden', !texto);
    $cif.toggleClass('border-red-400', !!texto);
    $btn.prop('disabled', !!texto).toggleClass('opacity-60', !!texto);
  }
  function comprobar() {
    var v = normal($cif.val());
    if (v === ultimo) return;
    ultimo = v;
    if (peticion) peticion.abort();
    if (v.length < 5) { mostrar(''); return; }
    peticion = $.getJSON('{{ route('clientes.comprobar-cif') }}', { cif: $cif.val() })
      .done(function (d) { if (normal($cif.val()) === v) mostrar(d.aviso); });
  }
  $cif.on('input', function () { clearTimeout(espera); espera = setTimeout(comprobar, 600); })
      .on('change blur', function () { clearTimeout(espera); comprobar(); });
  if ($cif.val()) comprobar();
});
</script>
@endpush
