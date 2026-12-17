{{-- Recursos Humanos: fichaje (antes recursos_humanos.php) --}}
@extends(session()->has('comercial_id') ? 'layouts.app' : 'layouts.rrhh')
@section('title','Recursos Humanos') @section('page-title','Recursos Humanos')
@php
  $botones = [
    'ENTRADA'  => ['texto' => 'Comenzar',  'clase' => 'bg-emerald-600 hover:bg-emerald-700', 'icono' => 'M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z'],
    'SALIDA'   => ['texto' => 'Terminar',  'clase' => 'bg-red-600 hover:bg-red-700',         'icono' => 'M5.25 7.5A2.25 2.25 0 0 1 7.5 5.25h9a2.25 2.25 0 0 1 2.25 2.25v9a2.25 2.25 0 0 1-2.25 2.25h-9a2.25 2.25 0 0 1-2.25-2.25v-9Z'],
    'PARADA'   => ['texto' => 'Parar',     'clase' => 'bg-amber-500 hover:bg-amber-600',     'icono' => 'M15.75 5.25v13.5m-7.5-13.5v13.5'],
    'CONTINUA' => ['texto' => 'Continuar', 'clase' => 'bg-marca-700 hover:bg-marca-900',     'icono' => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99'],
  ];
@endphp
@section('content')
<div class="max-w-3xl mx-auto space-y-4">

  {{-- Empleado y estado actual --}}
  <div class="crm-card p-4 sm:p-5">
    <div class="flex items-center gap-4">
      <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-br from-marca-500 to-marca-900 flex items-center justify-center text-white text-lg font-head font-bold shrink-0">
        {{ strtoupper(mb_substr($nombre ?? '?', 0, 2)) }}
      </div>
      <div class="flex-1 min-w-0">
        <h2 class="font-head font-bold text-lg text-slate-900 break-words">{{ $nombre ?? '—' }}</h2>
        <p class="text-slate-500 text-sm">Empleado {{ $usuario }}</p>
      </div>
      @if(session()->has('comercial_id'))
        <form method="POST" action="{{ route('rrhh.salir') }}" class="shrink-0">@csrf
          <button type="submit" class="btn btn-secondary min-h-[40px]">Salir</button>
        </form>
      @endif
    </div>
    <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3">
      <span class="text-sm text-slate-500">Estado actual</span>
      <span id="estado-actual" class="badge badge-gray text-sm">Consultando…</span>
    </div>
  </div>

  <div id="rrhh-aviso" class="hidden rounded-lg border px-4 py-3 text-sm font-medium" role="status"></div>

  {{-- Botones de fichaje: solo se activan los que tocan según el estado --}}
  <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
    @foreach($botones as $tipo => $b)
      <button type="button" data-fichar="{{ $tipo }}" disabled
              class="flex min-h-[96px] flex-col items-center justify-center gap-2 rounded-2xl px-3 py-4 font-head text-base sm:text-lg font-bold uppercase tracking-wide text-white shadow-sm transition {{ $b['clase'] }} disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $b['icono'] }}"/></svg>
        {{ $b['texto'] }}
      </button>
    @endforeach
  </div>
  <p class="text-center text-xs text-slate-400">La hora del fichaje la pone el servidor de Recursos Humanos. Si lo permites, se guarda también tu ubicación.</p>

  {{-- Fichajes de hoy: entradas, paradas, continuaciones y salidas --}}
  <div class="crm-card p-4 sm:p-5">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
      <h3 class="font-head text-base font-bold text-slate-900">Fichajes de hoy</h3>
      <span class="text-sm text-slate-500">Trabajado: <strong id="rrhh-trabajado" class="font-mono text-slate-900">—</strong></span>
    </div>
    <ol id="rrhh-registros" class="mt-3 space-y-0">
      <li><x-cargando texto="Cargando fichajes…" class="py-6" /></li>
    </ol>
  </div>
</div>

{{-- Confirmación (hoja inferior en móvil, ventana centrada en escritorio).
     El alto se ajusta a la zona visible (ajustarModal): con el teclado abierto no se sale de la pantalla. --}}
<div id="modal-fichar" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-900/50 p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="modal-titulo">
  <div class="w-full sm:max-w-md max-h-full overflow-y-auto overscroll-contain rounded-t-2xl sm:rounded-2xl bg-white p-5 shadow-xl">
    <h3 id="modal-titulo" class="font-head text-lg font-bold text-slate-900">Fichar <span id="modal-tipo"></span></h3>
    <p class="mt-1 text-sm text-slate-500" id="modal-hora"></p>
    <label for="inp-comentario" class="form-label mt-4">Comentario (opcional)</label>
    <textarea id="inp-comentario" rows="2" maxlength="250" class="form-input" placeholder="Ej.: visita en obra, médico…"></textarea>
    <div class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:justify-end">
      <button type="button" id="btn-cancelar" class="btn btn-secondary justify-center min-h-[44px]">Cancelar</button>
      <button type="button" id="btn-aceptar" class="btn btn-primary justify-center min-h-[44px] sm:min-w-[9rem]">Fichar</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var NOMBRES = { ENTRADA: 'Trabajando', CONTINUA: 'Trabajando', PARADA: 'En pausa', SALIDA: 'Fuera de jornada', '': 'Sin fichar' };
  var COLORES = { ENTRADA: 'badge-green', CONTINUA: 'badge-green', PARADA: 'badge-yellow', SALIDA: 'badge-gray', '': 'badge-gray' };
  var TEXTOS  = { ENTRADA: 'ENTRADA (comenzar)', SALIDA: 'SALIDA (terminar)', PARADA: 'PARADA (parar)', CONTINUA: 'CONTINUAR' };
  var tipoElegido = null;

  function aviso(texto, tipo) {
    var a = document.getElementById('rrhh-aviso');
    a.className = 'rounded-lg border px-4 py-3 text-sm font-medium ' + (tipo === 'ok'
      ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-700');
    a.textContent = texto;
  }
  function pintar(r) {
    var e = document.getElementById('estado-actual');
    e.className = 'badge text-sm ' + (COLORES[r.estado] || 'badge-blue');
    e.textContent = NOMBRES[r.estado] !== undefined ? NOMBRES[r.estado] : r.estado;
    document.querySelectorAll('[data-fichar]').forEach(function (b) {
      b.disabled = (r.permitidos || []).indexOf(b.getAttribute('data-fichar')) === -1;
    });
  }
  var REGISTRO = {
    ENTRADA:  { texto: 'Entrada',   punto: 'bg-emerald-500' },
    PARADA:   { texto: 'Parada',    punto: 'bg-amber-500' },
    CONTINUA: { texto: 'Continúa',  punto: 'bg-marca-500' },
    SALIDA:   { texto: 'Salida',    punto: 'bg-red-500' }
  };
  function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
  function cargarRegistros() {
    $.getJSON('{{ route("rrhh.registros") }}', function (r) {
      $('#rrhh-trabajado').text(r.trabajado + (r.trabajando ? ' (en curso)' : ''));
      if (!r.registros.length) {
        $('#rrhh-registros').html('<li class="py-4 text-center text-sm text-slate-500">Todavía no has fichado hoy.</li>');
        return;
      }
      $('#rrhh-registros').html(r.registros.map(function (x, i) {
        var d = REGISTRO[x.tipo] || { texto: x.tipo, punto: 'bg-slate-400' };
        var linea = i < r.registros.length - 1 ? '<span class="absolute left-[7px] top-6 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>' : '';
        return '<li class="relative flex gap-3 pb-4 last:pb-0">' + linea +
          '<span class="relative mt-1.5 h-[15px] w-[15px] shrink-0 rounded-full ring-4 ring-white ' + d.punto + '"></span>' +
          '<div class="min-w-0 flex-1"><div class="flex items-baseline justify-between gap-3">' +
          '<span class="font-semibold text-slate-900">' + esc(d.texto) + '</span>' +
          '<span class="font-mono text-sm text-slate-600">' + esc(x.hora_corta) + '</span></div>' +
          (x.comentario ? '<p class="text-sm text-slate-500 break-words">' + esc(x.comentario) + '</p>' : '') +
          '</div></li>';
      }).join(''));
    }).fail(function (x) {
      $('#rrhh-registros').html('<li class="py-4 text-center text-sm text-red-600">' +
        esc((x.responseJSON && x.responseJSON.mensaje) || 'No se pudieron cargar los fichajes de hoy.') + '</li>');
    });
  }
  function bloquear() { document.querySelectorAll('[data-fichar]').forEach(function (b) { b.disabled = true; }); }
  function cargarEstado() {
    $.getJSON('{{ route("rrhh.estado") }}', pintar).fail(function (x) {
      var e = document.getElementById('estado-actual'); e.className = 'badge badge-red text-sm'; e.textContent = 'Sin conexión';
      aviso((x.responseJSON && x.responseJSON.mensaje) || 'No se puede conectar con Recursos Humanos.', 'error');
    });
  }
  function abrir(tipo) {
    tipoElegido = tipo;
    document.getElementById('modal-tipo').textContent = TEXTOS[tipo] || tipo;
    document.getElementById('modal-hora').textContent = new Date().toLocaleString('es-ES', { dateStyle: 'full', timeStyle: 'short' });
    var m = document.getElementById('modal-fichar'); m.classList.remove('hidden'); m.classList.add('flex');
    document.documentElement.style.overflow = 'hidden';   // la página de detrás no se mueve
    ajustarModal();
    // Solo con ratón: en móvil abriría el teclado y taparía los botones
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) document.getElementById('inp-comentario').focus();
  }
  function cerrar() {
    var m = document.getElementById('modal-fichar'); m.classList.add('hidden'); m.classList.remove('flex');
    document.documentElement.style.overflow = '';
    if (m.contains(document.activeElement)) document.activeElement.blur();   // cierra el teclado
  }
  // El modal ocupa justo la zona visible: en iPhone el teclado no encoge la ventana, solo visualViewport
  function ajustarModal() {
    var v = window.visualViewport, m = document.getElementById('modal-fichar');
    if (!v || m.classList.contains('hidden')) return;
    m.style.top = v.offsetTop + 'px'; m.style.height = v.height + 'px'; m.style.bottom = 'auto';
  }
  if (window.visualViewport) {
    visualViewport.addEventListener('resize', ajustarModal);
    visualViewport.addEventListener('scroll', ajustarModal);
  }

  // Ubicación opcional: se espera como mucho 6 s (el sistema antiguo la pedía pero no la esperaba)
  function ubicacion(cb) {
    if (!navigator.geolocation) return cb(null);
    var hecho = false, fin = function (p) { if (!hecho) { hecho = true; cb(p); } };
    setTimeout(function () { fin(null); }, 6000);
    navigator.geolocation.getCurrentPosition(function (p) { fin(p.coords); }, function () { fin(null); },
      { enableHighAccuracy: true, timeout: 5500, maximumAge: 60000 });
  }

  document.querySelectorAll('[data-fichar]').forEach(function (b) {
    b.addEventListener('click', function () { abrir(b.getAttribute('data-fichar')); });
  });
  document.getElementById('btn-cancelar').addEventListener('click', cerrar);
  document.getElementById('modal-fichar').addEventListener('click', function (e) { if (e.target === this) cerrar(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrar(); });

  document.getElementById('btn-aceptar').addEventListener('click', function () {
    var btn = this; btn.disabled = true; btn.textContent = 'Fichando…'; bloquear();
    ubicacion(function (c) {
      $.post('{{ route("rrhh.fichar") }}', {
        tipo: tipoElegido, comentario: $('#inp-comentario').val(),
        latitud: c ? c.latitude : '', longitud: c ? c.longitude : ''
      }).done(function (r) {
        aviso(r.mensaje, 'ok'); pintar(r); $('#inp-comentario').val(''); cerrar(); cargarRegistros();
      }).fail(function (x) {
        aviso((x.responseJSON && x.responseJSON.mensaje) || 'No se pudo fichar. Inténtalo de nuevo.', 'error');
        cerrar(); cargarEstado();
      }).always(function () { btn.disabled = false; btn.textContent = 'Fichar'; });
    });
  });

  cargarEstado();
  cargarRegistros();
  setInterval(cargarRegistros, 60000);   // el tiempo trabajado avanza mientras está en jornada
})();
</script>
@endpush
