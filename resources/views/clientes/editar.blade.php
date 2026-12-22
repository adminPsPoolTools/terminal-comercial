@extends('layouts.app')
@section('title', 'Editar Cliente')
@section('page-title', 'Editar Cliente')

@section('content')
<div class="max-w-4xl space-y-5">

  {{-- Header --}}
  <div class="crm-card p-4 flex items-center justify-between">
    <h1 class="font-head font-bold text-lg text-slate-900">Editar Cliente · {{ $cliente->DESCRIPCION ?? $codigo }}</h1>
    <a href="{{ route('clientes.detalle', $codigo) }}" class="btn btn-secondary btn-sm">← Volver</a>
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

  <form method="POST" action="{{ route('clientes.update', $codigo) }}" class="space-y-5">
    @csrf

    {{-- Datos principales --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Datos principales</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div class="sm:col-span-2">
          <label class="form-label">Nombre / Razón social <span class="text-red-500">*</span></label>
          <input type="text" name="descripcion" value="{{ old('descripcion', $cliente->DESCRIPCION ?? '') }}" class="form-input @error('descripcion') border-red-400 @enderror" required>
          @error('descripcion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">CIF / NIF</label>
          <input type="text" name="cif" value="{{ old('cif', $cliente->CIF ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Alias</label>
          <input type="text" name="alias" value="{{ old('alias', $cliente->ALIAS ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Categoría <span class="text-red-500">*</span></label>
          <select name="categoria" class="form-select @error('categoria') border-red-400 @enderror" required>
            <option value="">— Seleccionar —</option>
            @foreach($categorias as $c)
              <option value="{{ $c->CODIGO }}" {{ old('categoria', $categoriaCodigo) == $c->CODIGO ? 'selected' : '' }}>{{ $c->DESCRIPCIONCATEGORIA }}</option>
            @endforeach
          </select>
          @error('categoria')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Tipo de cliente</label>
          <select name="tipocliente" class="form-select">
            <option value="">— Seleccionar —</option>
            @foreach($tipos as $t)
              <option value="{{ $t->CODIGO }}" {{ old('tipocliente', $tipoCodigo) == $t->CODIGO ? 'selected' : '' }}>{{ $t->DESCRIPCION }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="form-label">Contacto</label>
          <input type="text" name="contacto" value="{{ old('contacto', $contactoNombre) }}" class="form-input" placeholder="Nombre del contacto">
        </div>

        <div>
          <label class="form-label">Tipo fiscal</label>
          <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1.5">
            @foreach(['N' => 'Nacional', 'I' => 'Intracomunitario', 'E' => 'Extracomunitario'] as $val => $lbl)
            <label class="flex min-h-[40px] items-center gap-1.5 text-sm text-slate-700 cursor-pointer lg:min-h-0">
              <input type="radio" name="es_extracomunitario" value="{{ $val }}" {{ old('es_extracomunitario', $cliente->ES_EXTRACOMUNITARIO ?? 'N') === $val ? 'checked' : '' }} class="accent-marca-700">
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
          <input type="text" name="direccion" value="{{ old('direccion', $cliente->DIRECCION ?? '') }}" class="form-input @error('direccion') border-red-400 @enderror" required>
          @error('direccion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">CP <span class="text-red-500">*</span></label>
          <input type="text" name="cp" value="{{ old('cp', $cliente->CP ?? '') }}" class="form-input @error('cp') border-red-400 @enderror" required>
          @error('cp')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Población <span class="text-red-500">*</span></label>
          <input type="text" name="poblacion" value="{{ old('poblacion', $cliente->POBLACION ?? '') }}" class="form-input @error('poblacion') border-red-400 @enderror" required>
          @error('poblacion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Provincia <span class="text-red-500">*</span></label>
          <select name="provincia" class="form-select @error('provincia') border-red-400 @enderror" required>
            <option value="">— Seleccionar —</option>
            @foreach($provincias as $p)
              <option value="{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}" {{ old('provincia', $cliente->PROVINCIA ?? '') == ($p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO) ? 'selected' : '' }}>
                {{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}
              </option>
            @endforeach
          </select>
          @error('provincia')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Comarca</label>
          <input type="text" name="comarca" value="{{ old('comarca', $cliente->COMARCA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">País <span class="text-red-500">*</span></label>
          <input type="text" name="pais" value="{{ old('pais', $cliente->PAIS ?? 'ESPAÑA') }}" class="form-input @error('pais') border-red-400 @enderror" required>
          @error('pais')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Ap. Correos</label>
          <input type="text" name="apcorreos" value="{{ old('apcorreos', $cliente->APCORREOS ?? '') }}" class="form-input">
        </div>

      </div>
    </div>

    {{-- Contacto --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Contacto</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div>
          <label class="form-label">Teléfono fijo <span class="text-red-500">*</span></label>
          <input type="tel" name="telefonofijo" value="{{ old('telefonofijo', $cliente->TELEFONOFIJO ?? '') }}" class="form-input @error('telefonofijo') border-red-400 @enderror" required>
          @error('telefonofijo')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
          <label class="form-label">Móvil</label>
          <input type="tel" name="telefonomovil" value="{{ old('telefonomovil', $cliente->TELEFONOMOVIL ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Fax</label>
          <input type="tel" name="fax" value="{{ old('fax', $cliente->FAX ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Email <span class="text-red-500">*</span></label>
          <input type="email" name="correo" value="{{ old('correo', $cliente->CORREO ?? '') }}" class="form-input @error('correo') border-red-400 @enderror" required>
          @error('correo')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="sm:col-span-2">
          <label class="form-label">Web</label>
          <input type="text" name="web" value="{{ old('web', $cliente->WEB ?? '') }}" class="form-input" placeholder="https://...">
        </div>

      </div>
    </div>

    {{-- Dirección de envío: plegada; abierta si el cliente ya tiene alguna o si vuelve con datos --}}
    @php $hayEnvio = collect(['direccionenviomercancia','cpenviomercancia','poblacionenviomercancia','provinciaenviomercancia','telefonofijoenviomercancia','telefonomovilenviomercancia','faxenviomercancia','correoenviomercancia'])->contains(fn ($c) => filled(old($c, $cliente->{strtoupper($c)} ?? ''))); @endphp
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
          <input type="text" name="direccionenviomercancia" value="{{ old('direccionenviomercancia', $cliente->DIRECCIONENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">CP</label>
          <input type="text" name="cpenviomercancia" value="{{ old('cpenviomercancia', $cliente->CPENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Población</label>
          <input type="text" name="poblacionenviomercancia" value="{{ old('poblacionenviomercancia', $cliente->POBLACIONENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Provincia</label>
          <select name="provinciaenviomercancia" class="form-select">
            <option value="">— Seleccionar —</option>
            @foreach($provincias as $p)
              <option value="{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}" {{ old('provinciaenviomercancia', $cliente->PROVINCIAENVIOMERCANCIA ?? '') == ($p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO) ? 'selected' : '' }}>
                {{ $p->DESCRIPCION ?? $p->PROVINCIA ?? $p->CODIGO }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label class="form-label">Teléfono</label>
          <input type="tel" name="telefonofijoenviomercancia" value="{{ old('telefonofijoenviomercancia', $cliente->TELEFONOFIJOENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Móvil</label>
          <input type="tel" name="telefonomovilenviomercancia" value="{{ old('telefonomovilenviomercancia', $cliente->TELEFONOMOVILENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Fax</label>
          <input type="tel" name="faxenviomercancia" value="{{ old('faxenviomercancia', $cliente->FAXENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

        <div>
          <label class="form-label">Email</label>
          <input type="email" name="correoenviomercancia" value="{{ old('correoenviomercancia', $cliente->CORREOENVIOMERCANCIA ?? '') }}" class="form-input">
        </div>

      </div>
    </details>

    {{-- Comentarios --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Comentarios</h3>
      <div class="space-y-4">

        <div>
          <label class="form-label">Comentario comercial</label>
          <textarea name="comentario_comercial_cliente" rows="3" class="form-input">{{ old('comentario_comercial_cliente', $cliente->COMENTARIO_COMERCIAL_CLIENTE ?? '') }}</textarea>
        </div>

        <div>
          <label class="form-label">Alerta comercial</label>
          <textarea name="comentario_alerta_comercial" rows="2" class="form-input" placeholder="Este texto aparecerá como alerta en la ficha del cliente">{{ old('comentario_alerta_comercial', $cliente->COMENTARIO_ALERTA_COMERCIAL ?? '') }}</textarea>
        </div>

        <div>
          <label class="form-label">Observaciones</label>
          <textarea name="libre10_cliente" rows="2" class="form-input">{{ old('libre10_cliente', $cliente->LIBRE10_CLIENTE ?? '') }}</textarea>
        </div>

      </div>
    </div>

    {{-- Temporadas y horarios --}}
    @include('clientes._temporadas', ['temporadas' => $temporadas, 'obligatorio' => true])

    {{-- Acciones --}}
    <div class="flex items-center justify-end gap-3 pb-4">
      <a href="{{ route('clientes.detalle', $codigo) }}" class="btn btn-secondary">Cancelar</a>
      <button type="submit" class="btn btn-primary">Guardar cambios</button>
    </div>

  </form>
</div>
@endsection
