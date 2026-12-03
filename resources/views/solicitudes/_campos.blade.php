{{-- Campos de la solicitud (crear y editar). $s: solicitud existente o null. --}}
@php
  $s = $s ?? null;
  $fechaS = $s ? substr((string) ($s->FECHA ?? ''), 0, 10) : '';
  if ($fechaS !== '' && preg_match('#^(\d{2})[./-](\d{2})[./-](\d{4})$#', $fechaS, $m)) { $fechaS = "$m[3]-$m[2]-$m[1]"; }
  $v = [
    'fecha'     => old('fecha', $fechaS ?: date('Y-m-d')),
    'hora'      => old('hora', $s ? substr((string) ($s->HORA ?? ''), 0, 5) : date('H:i')),
    'proyecto'  => (string) old('proyecto', $s->PROYECTO ?? ''),
    'caracter'  => (string) old('caracter', $s->CARACTER ?? '2'),
    'categoria' => (string) old('categoria', $s->CATEGORIA_SOLICITUD ?? ''),
    'correo'    => old('correo', $s->CORREO_PRESUPUESTO ?? ''),
    'plantilla' => old('plantilla', $s->TEXTO_PLANTILLA ?? ''),
  ];
@endphp

<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Datos generales</h3>
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div>
      <label for="sol-fecha" class="form-label">Fecha <span class="text-red-500">*</span></label>
      <input id="sol-fecha" type="date" name="fecha" class="form-input" value="{{ $v['fecha'] }}" required>
    </div>
    <div>
      <label for="sol-hora" class="form-label">Hora <span class="text-red-500">*</span></label>
      <input id="sol-hora" type="time" name="hora" class="form-input" value="{{ $v['hora'] }}" required>
    </div>
    <div>
      <label for="sol-proyecto" class="form-label">Proyecto <span class="text-red-500">*</span></label>
      <select id="sol-proyecto" name="proyecto" class="form-select" required>
        <option value="">— Seleccionar —</option>
        @foreach($proyectos as $p)
          <option value="{{ $p->CODIGO ?? '' }}" @selected(trim((string) ($p->CODIGO ?? '')) === trim($v['proyecto']))>{{ $p->DESCRIPCION ?? $p->CODIGO ?? '' }}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>

<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Clasificación</h3>
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
      <label for="sol-caracter" class="form-label">Carácter <span class="text-red-500">*</span></label>
      <select id="sol-caracter" name="caracter" class="form-select" required>
        @foreach($caracteres as $c)
          <option value="{{ $c->CODIGO ?? '' }}" @selected(trim((string) ($c->CODIGO ?? '')) === trim($v['caracter']))>{{ $c->DESCRIPCION ?? $c->CODIGO ?? '' }}</option>
        @endforeach
      </select>
      <p class="text-xs text-slate-400 mt-1">Solo se permiten: Urgente, Muy urgente, Pedido.</p>
    </div>
    <div>
      <label for="sol-categoria" class="form-label">Categoría <span class="text-red-500">*</span></label>
      <select id="sol-categoria" name="categoria" class="form-select" required>
        <option value="">— Seleccionar —</option>
        @foreach($categorias as $c)
          <option value="{{ $c->CODIGO ?? '' }}" @selected(trim((string) ($c->CODIGO ?? '')) === trim($v['categoria']))>{{ $c->DESCRIPCIONCATEGORIA ?? $c->DESCRIPCION ?? $c->CODIGO ?? '' }}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>

<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Contenido</h3>
  <div class="space-y-4">
    <div>
      <label for="sol-correo" class="form-label">Correo electrónico</label>
      <input id="sol-correo" type="email" name="correo" class="form-input" list="correos-list"
             value="{{ $v['correo'] }}" placeholder="correo@ejemplo.com">
      @if(!empty($correos))
      <datalist id="correos-list">
        @foreach($correos as $c)
          @if(!empty($c->CORREO))<option value="{{ $c->CORREO }}">@endif
        @endforeach
      </datalist>
      @endif
    </div>
    <div>
      <label for="sol-plantilla" class="form-label">Texto / Plantilla</label>
      <textarea id="sol-plantilla" name="plantilla" rows="6" class="form-input"
                placeholder="Describe la solicitud de presupuesto...">{{ $v['plantilla'] }}</textarea>
    </div>
  </div>
</div>
