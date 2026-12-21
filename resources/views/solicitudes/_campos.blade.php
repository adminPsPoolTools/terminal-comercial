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

@php
  $exp = $expediente ?? null;
  $expCodigo = (string) old('expediente', $exp['codigo'] ?? '');
  $expNombre = (string) old('expediente_nombre', $exp['descripcion'] ?? '');
@endphp
<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Expediente <span class="normal-case font-normal">(opcional)</span></h3>
  <input type="hidden" id="exp-codigo" name="expediente" value="{{ $expCodigo }}">
  <input type="hidden" id="exp-nombre" name="expediente_nombre" value="{{ $expNombre }}">

  <div id="exp-buscador" @class(['hidden' => $expCodigo !== ''])>
    <label for="exp-buscar" class="form-label">Asignar a un expediente</label>
    <input id="exp-buscar" type="search" class="form-input" placeholder="Descripción o número de expediente…" autocomplete="off" enterkeyhint="search" aria-controls="exp-resultados" aria-describedby="exp-aviso">
    <p id="exp-aviso" class="mt-2 text-sm text-slate-500" aria-live="polite">Escribe al menos 2 letras o el número.</p>
    <ul id="exp-resultados" class="mt-2 max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 empty:hidden"></ul>
  </div>

  <div id="exp-elegido" @class(['items-center justify-between gap-3 rounded-lg bg-marca-50 p-3', 'flex' => $expCodigo !== '', 'hidden' => $expCodigo === ''])>
    <div class="min-w-0">
      <p id="exp-elegido-nombre" class="break-words font-medium text-slate-900">{{ $expNombre ?: 'Expediente ' . $expCodigo }}</p>
      <p class="font-mono text-xs text-slate-500">Expediente <span id="exp-elegido-codigo">{{ $expCodigo }}</span></p>
    </div>
    <button type="button" id="exp-quitar" class="btn btn-secondary min-h-[40px] shrink-0">Quitar</button>
  </div>
</div>

@push('scripts')
<script>
(function () {
  var $q = $('#exp-buscar'), $lista = $('#exp-resultados'), $aviso = $('#exp-aviso'), espera = null, peticion = null;
  var AYUDA = 'Escribe al menos 2 letras o el número.';
  function avisar(t, error) { $aviso.text(t).toggleClass('text-red-600', !!error).toggleClass('text-slate-500', !error); }
  function mostrar() {
    var c = $('#exp-codigo').val();
    $('#exp-buscador').toggleClass('hidden', !!c);
    $('#exp-elegido').toggleClass('hidden', !c).toggleClass('flex', !!c);
    $('#exp-elegido-nombre').text($('#exp-nombre').val() || 'Expediente ' + c);
    $('#exp-elegido-codigo').text(c);
  }
  function buscar() {
    var q = $q.val().trim();
    if (peticion) peticion.abort();
    $lista.empty();
    if (q.length < 2 && !/^\d+$/.test(q)) { avisar(AYUDA); return; }
    avisar('Buscando…');
    peticion = $.getJSON('{{ route("solicitudes.expedientes") }}', { q: q }).done(function (r) {
      avisar(!r.total ? 'Ningún expediente coincide.' : r.total > r.expedientes.length ? 'Se muestran ' + r.expedientes.length + ' de ' + r.total + '. Escribe algo más para afinar.' : '');
      r.expedientes.forEach(function (e) {
        var datos = [e.fecha, e.estado].filter(Boolean).join(' · ');
        $('<button type="button" class="flex min-h-[44px] w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-marca-50 focus:bg-marca-50">')
          .append($('<span class="min-w-0">').append(
              $('<span class="block break-words text-slate-900">').text(e.descripcion || 'Sin descripción'),
              datos ? $('<span class="block text-xs text-slate-500">').text(datos) : null),
            $('<span class="shrink-0 font-mono text-xs text-slate-500">').text(e.codigo))
          .on('click', function () { $('#exp-codigo').val(e.codigo); $('#exp-nombre').val(e.descripcion); $lista.empty(); $q.val(''); avisar(AYUDA); mostrar(); })
          .appendTo($('<li>').appendTo($lista));
      });
    }).fail(function (x, motivo) { if (motivo !== 'abort') avisar('No se han podido buscar los expedientes. Inténtalo de nuevo.', true); });
  }
  $q.on('input', function () { clearTimeout(espera); espera = setTimeout(buscar, 300); });
  $q.on('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();                               // Intro busca (o elige el único), no envía el formulario
    var $b = $lista.find('button');
    if ($b.length === 1) $b.click(); else { clearTimeout(espera); buscar(); }
  });
  $('#exp-quitar').on('click', function () { $('#exp-codigo, #exp-nombre').val(''); mostrar(); $q.trigger('focus'); });
})();
</script>
@endpush

<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Contenido</h3>
  <div class="space-y-4">
    <div>
      <label for="sol-correo" class="form-label">Correo electrónico</label>
      <input id="sol-correo" type="email" name="correo" class="form-input" list="correos-list"
             value="{{ $v['correo'] }}" placeholder="correo@ejemplo.com">
      <datalist id="correos-list">
        @foreach($correos ?? [] as $c)
          @if(!empty($c->CORREO))<option value="{{ $c->CORREO }}">@endif
        @endforeach
      </datalist>
    </div>
    <div>
      <label for="sol-plantilla" class="form-label">Texto / Plantilla</label>
      <textarea id="sol-plantilla" name="plantilla" rows="6" class="form-input"
                placeholder="Describe la solicitud de presupuesto...">{{ $v['plantilla'] }}</textarea>
    </div>
  </div>
</div>
