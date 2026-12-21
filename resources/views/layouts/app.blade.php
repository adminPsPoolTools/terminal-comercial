<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'CRM Comercial') · Ps-pool</title>

  <meta name="theme-color" content="#042c5a">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/marca/favicon-32.png') }}">
  <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('img/marca/favicon-192.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('img/marca/apple-touch-icon.png') }}">

  {{-- Fuentes: preconnect + link (más rápido que @import dentro del CSS) --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap">

  {{-- CSS propio y después Tailwind compilado (npm run css). El orden importa: las utilidades
       de Tailwind ganan a app.css, igual que con el antiguo CDN. --}}
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">

  @stack('styles')
</head>

<body class="h-full bg-slate-100 text-slate-900 font-body antialiased">

{{-- ══════════════════════════════════════════════════════
     APP SHELL
══════════════════════════════════════════════════════ --}}
<div class="flex h-full">

  {{-- ══ SIDEBAR ════════════════════════════════════════ --}}
  <aside id="sidebar"
         class="fixed top-0 left-0 bottom-0 w-64 bg-sidebar flex flex-col overflow-y-auto overflow-x-hidden z-50">

    {{-- Logo --}}
    <a href="{{ route('agenda.index') }}" class="block px-5 pt-5 pb-4 border-b border-sidebar-border shrink-0">
      <x-logo variante="blanco" class="h-10 w-auto" />
      <div class="mt-2 text-[10px] font-semibold text-marca-300 uppercase tracking-[0.2em]">Terminal comercial</div>
    </a>

    {{-- Nav --}}
    <nav class="flex-1 px-3 py-4 space-y-0.5">

      {{-- Sección Principal --}}
      <p class="px-3 pt-2 pb-1 text-[10px] font-semibold uppercase tracking-widest text-marca-300/70">Principal</p>

      @php
        $nav = [
          ['route'=>'agenda.index',      'label'=>'Agenda',         'icon'=>'calendar'],
          ['route'=>'clientes.index',    'label'=>'Clientes',       'icon'=>'users'],
          ['route'=>'articulos.index',   'label'=>'Artículos',      'icon'=>'package'],
          ['route'=>'visitas.index',     'label'=>'Visitas',        'icon'=>'map-pin'],
          ['route'=>'solicitudes.index', 'label'=>'Solicitudes',    'icon'=>'mail'],
          ['route'=>'presupuestos.index','label'=>'Presupuestos',   'icon'=>'file-text'],
          ['route'=>'expedientes.index', 'label'=>'Expedientes',    'icon'=>'folder'],
          ['route'=>'gastos.index',      'label'=>'Gastos',         'icon'=>'dollar'],
          ['route'=>'pedidos.index',     'label'=>'Pedidos',        'icon'=>'shopping-cart'],
        ];
      @endphp

      @foreach($nav as $item)
        @if($item['route'] === 'agenda.index')
          {{-- Agenda: los globos son enlaces propios que abren la agenda ya filtrada
               (rojo = con alarma, amarillo = recordatorios de los próximos 5 días) --}}
          <div class="relative">
            <a href="{{ route($item['route']) }}"
               class="nav-link flex items-center gap-3 px-3 py-2.5 pr-24 rounded-lg text-marca-100/80 text-sm font-medium hover:text-white {{ request()->routeIs($item['route']) ? 'active' : '' }}"
               data-route="{{ $item['route'] }}">
              @include('partials.icon', ['name' => $item['icon']])
              {{ $item['label'] }}
            </a>
            <div class="absolute inset-y-0 right-2 flex items-center gap-1">
              <a id="badge-alarma" href="{{ route('agenda.index', ['filtro' => 'alarmas']) }}"
                 class="hidden min-w-[28px] rounded-full bg-red-500 px-2 py-1 text-center text-[11px] font-bold leading-none text-white hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-white"
                 title="Ver agendas con alarma" aria-label="Ver agendas con alarma">0</a>
              <a id="badge-recorda" href="{{ route('agenda.index', ['filtro' => 'recordatorios']) }}"
                 class="hidden min-w-[28px] rounded-full bg-amber-400 px-2 py-1 text-center text-[11px] font-bold leading-none text-slate-900 hover:bg-amber-300 focus:outline-none focus:ring-2 focus:ring-white"
                 title="Ver recordatorios de los próximos 5 días" aria-label="Ver recordatorios de los próximos 5 días">0</a>
            </div>
          </div>
        @else
        <a href="{{ route($item['route']) }}"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-marca-100/80 text-sm font-medium hover:text-white {{ request()->routeIs($item['route']) ? 'active' : '' }}"
           data-route="{{ $item['route'] }}">
          @include('partials.icon', ['name' => $item['icon']])
          {{ $item['label'] }}
        </a>
        @endif
      @endforeach

      {{-- Sección Análisis --}}
      <p class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-widest text-marca-300/70">Análisis</p>

      @php
        $navAnalisis = [
          ['route'=>'listados.index',    'label'=>'Listados',       'icon'=>'list'],
          ['route'=>'objetivos.index',   'label'=>'Objetivos',      'icon'=>'target'],
          ['route'=>'incidencias.index', 'label'=>'Incidencias SAT','icon'=>'alert-triangle'],
        ];
      @endphp

      @foreach($navAnalisis as $item)
        <a href="{{ route($item['route']) }}"
           class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-marca-100/80 text-sm font-medium hover:text-white {{ request()->routeIs($item['route']) ? 'active' : '' }}"
           data-route="{{ $item['route'] }}">
          @include('partials.icon', ['name' => $item['icon']])
          {{ $item['label'] }}
        </a>
      @endforeach

      {{-- Sección Otros --}}
      <p class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-widest text-marca-300/70">Otros</p>

      <a href="{{ route('rrhh.index') }}"
         class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-marca-100/80 text-sm font-medium hover:text-white {{ request()->routeIs('rrhh.index') ? 'active' : '' }}">
        @include('partials.icon', ['name' => 'briefcase'])
        Recursos Humanos
      </a>

      {{-- Agenda técnico (no protegida por auth, referencia fija) --}}
      <a href="{{ route('agenda.index') }}?tecnico=1"
         class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-marca-100/80 text-sm font-medium hover:text-white">
        @include('partials.icon', ['name' => 'clock'])
        Agenda Técnico
        <span id="badge-alarma-t" class="ml-auto hidden text-[10px] font-bold bg-red-500 text-white rounded-full px-2 py-0.5">0</span>
      </a>

    </nav>

    {{-- User footer --}}
    <div class="shrink-0 p-3 border-t border-sidebar-border">
      <div class="flex items-center gap-3 px-2.5 py-2 rounded-lg bg-white/[.04]">
        <div id="user-avatar"
             class="w-8 h-8 rounded-full bg-gradient-to-br from-marca-500 to-marca-900
                    flex items-center justify-center text-white text-xs font-bold font-head shrink-0">
          {{ strtoupper(substr(session('comercial_nombre', '?'), 0, 1)) }}
        </div>
        <div class="min-w-0">
          <div class="text-xs font-semibold text-slate-100 truncate">
            {{ session('comercial_nombre', 'No identificado') }}
          </div>
          <div class="text-[10px] text-marca-200/70">Comercial</div>
        </div>
        {{-- Logout --}}
        <form method="POST" action="{{ route('auth.logout') }}" class="ml-auto">
          @csrf
          <button type="submit" title="Cerrar sesión"
                  class="p-2 -m-2 text-marca-200/70 hover:text-red-300 transition-colors">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
          </button>
        </form>
      </div>
    </div>

  </aside>

  {{-- Overlay móvil --}}
  <div id="sidebar-overlay" onclick="closeSidebar()"></div>

  {{-- ══ MAIN ══════════════════════════════════════════════ --}}
  <div id="main-content" class="flex-1 flex flex-col min-h-screen min-w-0 lg:ml-64">

    {{-- Topbar --}}
    <header class="sticky top-0 z-30 h-14 bg-white border-b border-slate-200 shadow-sm flex items-center gap-3 px-4 lg:px-6 shrink-0">

      {{-- Hamburger --}}
      <button id="hamburger" onclick="toggleSidebar()"
              class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100 transition-colors"
              aria-label="Abrir menú">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
          <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>

      {{-- Breadcrumb / Title --}}
      <div class="flex items-center gap-2 flex-1 min-w-0">
        <span class="font-head font-semibold text-slate-800 text-base truncate">
          @yield('page-title', 'Módulo Comercial')
        </span>
      </div>

      {{-- Right actions --}}
      <div class="flex items-center gap-3">
        <span class="hidden sm:block text-xs text-slate-400 font-medium">
          {{ session('comercial_nombre') }}
        </span>
      </div>
    </header>

    {{-- Content --}}
    <main id="content-area" class="flex-1">
      @yield('content')
    </main>

  </div>{{-- /main-content --}}

</div>{{-- /shell --}}

{{-- ══ jQuery ══════════════════════════════════════════════════ --}}
<script src="{{ asset('js/jquery.min.js') }}"></script>
{{-- Ordenar por columnas y buscador rápido en todas las tablas .crm-table (también las de AJAX) --}}
<script src="{{ asset('js/tablas.js') }}?v={{ @filemtime(public_path('js/tablas.js')) }}" defer></script>
{{-- Selectores con buscador: <select data-buscable> --}}
<script src="{{ asset('js/selector.js') }}?v={{ @filemtime(public_path('js/selector.js')) }}" defer></script>

{{-- ══ Global JS ═══════════════════════════════════════════════ --}}
<script>
// ── Sidebar mobile ──────────────────────────────────────────
function toggleSidebar() {
  var sb = document.getElementById('sidebar');
  var ov = document.getElementById('sidebar-overlay');
  var open = sb.classList.toggle('open');
  ov.classList.toggle('active', open);
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebar-overlay').classList.remove('active');
}
// close on Escape
document.addEventListener('keydown', function(e) { if(e.key==='Escape') closeSidebar(); });

// ── Componentes: panel de filtros plegable en móvil (x-filtros) y HTML de carga ──
window.CRM = window.CRM || {};
CRM.cargando = function (texto) {
  return '<div class="flex items-center justify-center gap-3 py-16 text-slate-400 text-sm"><span class="spinner"></span> ' + (texto || 'Cargando...') + '</div>';
};
CRM.filtros = function (id, abrir) {
  var p = document.getElementById(id); if (!p) return;
  if (abrir === undefined) abrir = p.classList.contains('hidden');
  p.classList.toggle('hidden', !abrir);
  p.classList.toggle('flex', abrir);
  var b = document.querySelector('[data-toggle-filtros="' + id + '"]');
  if (b) {
    b.setAttribute('aria-expanded', abrir);
    var c = b.querySelector('[data-chevron]'); if (c) c.classList.toggle('rotate-180', abrir);
  }
};
document.addEventListener('click', function (e) {
  var t = e.target.closest('[data-toggle-filtros]');
  if (t) { CRM.filtros(t.getAttribute('data-toggle-filtros')); return; }
  var b = e.target.closest('[data-filtros-buscar]');
  if (b && window.innerWidth < 1024) {   // móvil y tablet
    var p = b.closest('[data-filtros]');
    // plegar para ver los resultados (solo si el panel tiene botón «Filtros» para volver a abrirlo)
    if (p && document.querySelector('[data-toggle-filtros="' + p.id + '"]')) CRM.filtros(p.id, false);
  }
});

// ── Listados: cargar por AJAX y filtros que se aplican solos ──
// Carga url en destino; si se pide otra vez antes de acabar, solo cuenta la última.
CRM.listado = function (destino, url, datos, mensajeError) {
  var $d = $(destino), btn = document.getElementById('btn-buscar');
  if ($d.data('peticion')) $d.data('peticion').abort();
  if (btn) btn.disabled = true;
  $d.html(CRM.cargando());
  var esta = $.get(url, datos);
  $d.data('peticion', esta);
  esta.done(function (html) { $d.html(html); if (CRM.selectores) CRM.selectores(); })
    .fail(function (x, motivo) { if (motivo !== 'abort') $d.html($('<div class="empty-state">').text(mensajeError)); })
    .always(function () { if ($d.data('peticion') === esta) { $d.removeData('peticion'); if (btn) btn.disabled = false; } });
};
// Llama a buscar() al cambiar cualquier filtro del panel: desplegables al momento, fechas
// cuando están completas y textos al dejar de escribir (o con Intro).
CRM.autoFiltros = function (idPanel, buscar) {
  var espera = null, $p = $('#' + idPanel);
  function propio(e) { return e.target.getAttribute('role') !== 'combobox'; }   // no el buscador de los selectores
  function en(ms) { clearTimeout(espera); espera = setTimeout(buscar, ms); }
  $p.on('change', 'select', function () { en(0); });
  $p.on('change', 'input[type=date]', function () {
    clearTimeout(espera);
    if (!this.value || this.value >= '1990') en(400);   // al teclear, el año llega a medias (0002, 0020…)
  });
  $p.on('input', 'input[type=text], input[type=search]', function (e) { if (propio(e)) en(700); });
  $p.on('keydown', 'input[type=text], input[type=search]', function (e) {
    if (e.key === 'Enter' && propio(e)) { e.preventDefault(); clearTimeout(espera); $('#btn-buscar').click(); }
  });
};
// Provincia → carga sus poblaciones. Vacía la población al momento, antes de que se aplique el filtro.
CRM.provinciaPoblacion = function (prov, pob) {
  $(prov).on('change', function () {
    var v = this.value;
    $(pob).html('<option value="">Todas</option>');
    if (v) $.get('{{ route("presupuestos.poblaciones") }}', { provincia: v }, function (html) { if ($(prov).val() === v) $(pob).html(html); });
  });
};

// ── CSRF header for all AJAX ────────────────────────────────
$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

// ── Alarm polling ───────────────────────────────────────────
@if(session()->has('comercial_id'))
function pollAlarmas() {
  $.getJSON('{{ route("auth.alarmas") }}', function(d) {
    var ba = $('#badge-alarma'), br = $('#badge-recorda');
    d.alarmas > 0       ? ba.text(d.alarmas).removeClass('hidden')       : ba.addClass('hidden');
    d.recordatorios > 0 ? br.text(d.recordatorios).removeClass('hidden') : br.addClass('hidden');
  });
  $.getJSON('{{ route("auth.alarmas.tecnico") }}', function(d) {
    var bt = $('#badge-alarma-t');
    d.alarmas > 0 ? bt.text(d.alarmas).removeClass('hidden') : bt.addClass('hidden');
  });
}
pollAlarmas();
setInterval(pollAlarmas, 15000);
@endif

// ── Doble envío de formularios ──────────────────────────────
// Un formulario POST solo se envía una vez (doble clic o toque repetido en el móvil
// duplicaban altas). Se escucha en window para actuar después de los manejadores de
// cada pantalla: si uno ya ha cancelado el envío (AJAX), no se toca nada.
// Para excluir un formulario: data-reenviar.
(function () {
  function liberar(form) {
    delete form.dataset.enviando;
    $(form).find('[type=submit]').prop('disabled', false).removeClass('opacity-60 cursor-wait');
  }
  window.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || (form.method || '').toLowerCase() !== 'post' || form.hasAttribute('data-reenviar') || form.target) return;
    if (form.dataset.enviando) { e.preventDefault(); return; }
    if (e.defaultPrevented) return;
    form.dataset.enviando = '1';
    // Se desactivan después de enviar para que el botón pulsado siga viajando en el formulario
    setTimeout(function () { $(form).find('[type=submit]').prop('disabled', true).addClass('opacity-60 cursor-wait'); }, 0);
    setTimeout(function () { liberar(form); }, 20000);   // por si la respuesta no llega nunca
  });
  // Al volver atrás con el navegador, la página puede salir de la caché con el botón bloqueado
  window.addEventListener('pageshow', function () { $('form[data-enviando]').each(function () { liberar(this); }); });
})();
</script>

@stack('scripts')

<script>
/* ── initCrmTable: search + sort + pagination for any tab table ── */
window.initCrmTable = function(cid) {
  var $c = $('#' + cid);
  if (!$c.length) return;
  // Tarjetas en móvil: etiquetar todas las filas antes de paginar
  if (window.CRM && CRM.tablaMovil) $c.find('table').each(function(){ CRM.tablaMovil(this); });
  var $tbody = $c.find('table tbody');
  var all = $tbody.find('tr').toArray();
  var filtered = all.slice();
  // Filas por página: 10 / 20 / 50 / Todos (0), la misma preferencia que tablas.js (localStorage crm:porPagina)
  var guardado = null;
  try { guardado = localStorage.getItem('crm:porPagina'); } catch (e) {}
  var page = 1, ps = [10, 20, 50, 0].indexOf(+guardado) !== -1 && guardado !== null ? +guardado : (+$c.attr('data-por-pagina') || 10), sc = -1, asc = true;
  var $search = $c.find('.tab-search');
  var $count  = $c.find('.tab-count');
  var $prev   = $c.find('.btn-tab-prev');
  var $next   = $c.find('.btn-tab-next');
  var $info   = $c.find('.tab-page-info');

  function cellTxt(r, i) {
    return $(r).find('td').eq(i).text().trim().toLowerCase();
  }
  function render() {
    var n = filtered.length;
    var t = ps || Math.max(n, 1);
    var pages = Math.max(1, Math.ceil(n / t));
    if (page > pages) page = pages;
    $tbody.empty();
    filtered.slice((page-1)*t, page*t).forEach(function(r){ $tbody.append(r); });
    $prev.add($next).add($info).toggleClass('hidden', !ps);
    $count.text(n + (n===1?' registro':' registros'));
    $info.text(page + ' / ' + pages);
    $prev.prop('disabled', page <= 1);
    $next.prop('disabled', page >= pages);
    $c.find('th.srt').each(function(){
      var i = $(this).index();
      $(this).find('.sa').text(i===sc ? (asc?'↑':'↓') : '↕');
    });
  }
  function limpio(s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); }
  $search.on('input', function(){
    var palabras = limpio(this.value).split(' ').filter(Boolean);
    filtered = palabras.length ? all.filter(function(r){
      if (r.__texto === undefined) r.__texto = limpio(r.textContent);
      return palabras.every(function(p){ return r.__texto.indexOf(p) !== -1; });
    }) : all.slice();
    page = 1; render();
  });
  if ($prev.length && all.length > 10) {
    var $tam = $('<select class="form-select !w-auto !py-1 !pl-2 !pr-7 !text-xs" aria-label="Filas por página"></select>');
    [10, 20, 50, 0].forEach(function (v) { $tam.append($('<option>').val(v).text(v ? v + ' por pág.' : 'Todos')); });
    $tam.val(ps).on('change', function () {
      ps = +this.value; page = 1; render();
      try { localStorage.setItem('crm:porPagina', ps); } catch (e) {}
    }).insertBefore($prev);
  }
  $prev.on('click', function(){ if(page>1){page--;render();} });
  $next.on('click', function(){ page++;render(); });
  function parseDateVal(s) {
    var m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
    if (m) return m[3] + m[2].padStart(2,'0') + m[1].padStart(2,'0');
    if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.substring(0, 10).replace(/-/g,'');
    return null;
  }
  // $ths: la columna se busca por su posición real (puede haber cabeceras sin ordenar entre medias)
  var $orden = $('<select class="form-select w-full md:hidden" aria-label="Ordenar el listado"><option value="">Ordenar por…</option></select>');
  $c.find('th.srt').each(function(){
    var i = $(this).index(), t = $(this).clone().find('.sa').remove().end().text().trim();
    $orden.append($('<option>').val(i+':a').text(t+' ↑'), $('<option>').val(i+':d').text(t+' ↓'));
    $(this).css('cursor','pointer').on('click', function(e, dir){
      if(dir) { sc=i; asc = dir==='a'; } else if(sc===i) asc=!asc; else{sc=i;asc=true;}
      filtered.sort(function(a,b){
        var ta=cellTxt(a,i), tb=cellTxt(b,i);
        var da=parseDateVal(ta), db=parseDateVal(tb);
        if(da&&db) return asc?da.localeCompare(db):db.localeCompare(da);
        var na=parseFloat(ta.replace(/\./g,'').replace(',','.')),
            nb=parseFloat(tb.replace(/\./g,'').replace(',','.'));
        if(!isNaN(na)&&!isNaN(nb)) return asc?na-nb:nb-na;
        return asc?ta.localeCompare(tb,'es'):tb.localeCompare(ta,'es');
      });
      page=1; render();
    });
  });
  $orden.on('change', function(){
    var p = this.value.split(':'); if(!p[1]) return;
    $c.find('thead tr').last().children().eq(+p[0]).trigger('click', [p[1]]);
  });
  $search.parent().after($orden);
  render();
};
</script>

</body>
</html>
