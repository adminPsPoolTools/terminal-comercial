{{--
  Buscador de cliente para formularios de alta sin cliente fijado (Nueva solicitud, Nueva visita).
  @include('partials.elegir-cliente', ['form' => 'id-del-form', 'origen' => 'visitas'])
  Al elegir o quitar cliente lanza en el formulario el evento «cliente:elegido» (detail.codigo, '' si se quita),
  y no deja enviarlo sin cliente.
--}}
<input type="hidden" name="origen" value="{{ $origen }}">
<input type="hidden" id="cli-codigo" name="cliente" value="{{ old('cliente') }}">
<input type="hidden" id="cli-nombre" name="cliente_nombre" value="{{ old('cliente_nombre') }}">

<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Cliente</h3>

  <div id="cli-buscador">
    <label for="cli-buscar" class="form-label">Buscar cliente <span class="text-red-500">*</span></label>
    <input id="cli-buscar" type="search" class="form-input" placeholder="Nombre, código o teléfono…" autocomplete="off" enterkeyhint="search" aria-controls="cli-resultados" aria-describedby="cli-aviso">
    <p id="cli-aviso" class="mt-2 text-sm text-slate-500" aria-live="polite">Escribe al menos 2 letras.</p>
    <ul id="cli-resultados" class="mt-2 max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 empty:hidden"></ul>
  </div>

  <div id="cli-elegido" class="hidden items-center justify-between gap-3 rounded-lg bg-marca-50 p-3">
    <div class="min-w-0">
      <p id="cli-elegido-nombre" class="break-words font-medium text-slate-900"></p>
      <p id="cli-elegido-codigo" class="font-mono text-xs text-slate-500"></p>
    </div>
    <button type="button" id="cli-cambiar" class="btn btn-secondary min-h-[40px] shrink-0">Cambiar</button>
  </div>
</div>

@push('scripts')
<script>
(function () {
  var form = document.getElementById('{{ $form }}'), ultimo = null;
  var $q = $('#cli-buscar'), $lista = $('#cli-resultados'), $aviso = $('#cli-aviso'), espera = null, peticion = null;
  var AYUDA = 'Escribe al menos 2 letras.';

  function mostrar() {
    var codigo = $('#cli-codigo').val();
    $('#cli-buscador').toggleClass('hidden', !!codigo);
    $('#cli-elegido').toggleClass('hidden', !codigo).toggleClass('flex', !!codigo);
    $('#cli-elegido-nombre').text($('#cli-nombre').val() || 'Cliente ' + codigo);
    $('#cli-elegido-codigo').text('Código ' + codigo);
    if (codigo !== ultimo) form.dispatchEvent(new CustomEvent('cliente:elegido', { detail: { codigo: codigo } }));
    ultimo = codigo;
  }
  function elegir(c) { $('#cli-codigo').val(c.codigo); $('#cli-nombre').val(c.nombre); mostrar(); }
  function avisar(texto, error) { $aviso.text(texto).toggleClass('text-red-600', !!error).toggleClass('text-slate-500', !error); }

  function buscar() {
    var q = $q.val().trim();
    if (peticion) peticion.abort();
    $lista.empty();
    if (q.length < 2) { avisar(AYUDA); return; }
    avisar('Buscando…');
    var esta = peticion = $.getJSON('{{ route("clientes.buscar") }}', { q: q });
    esta.done(function (r) {
      avisar(!r.total ? 'Ningún cliente coincide.' : r.total > r.clientes.length ? 'Se muestran ' + r.clientes.length + ' de ' + r.total + '. Escribe algo más para afinar.' : '');
      r.clientes.forEach(function (c) {
        $('<button type="button" class="flex min-h-[44px] w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-marca-50 focus:bg-marca-50">')
          .append($('<span class="min-w-0 break-words text-slate-900">').text(c.nombre || '—'), $('<span class="shrink-0 font-mono text-xs text-slate-500">').text(c.codigo))
          .on('click', function () { elegir(c); })
          .appendTo($('<li>').appendTo($lista));
      });
    }).fail(function (x, motivo) { if (motivo !== 'abort') avisar('No se han podido buscar los clientes. Inténtalo de nuevo.', true); });
  }
  $q.on('input', function () { clearTimeout(espera); espera = setTimeout(buscar, 250); });
  $q.on('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();                               // Intro busca (o elige el único), no envía el formulario
    var $b = $lista.find('button');
    if ($b.length === 1) $b.click(); else { clearTimeout(espera); buscar(); }
  });
  $('#cli-cambiar').on('click', function () { $('#cli-codigo, #cli-nombre').val(''); mostrar(); $q.trigger('focus').trigger('select'); });
  form.addEventListener('submit', function (e) {
    if ($('#cli-codigo').val()) return;
    e.preventDefault();
    avisar('Falta elegir el cliente.', true); $q.trigger('focus');
  });
  setTimeout(mostrar, 0);   // después de que el formulario registre su «cliente:elegido» (cliente ya elegido al volver con errores)
  if (!$('#cli-codigo').val()) $.getJSON('{{ route("clientes.buscar") }}');   // deja el listado preparado para que la primera búsqueda sea rápida
})();
</script>
@endpush
