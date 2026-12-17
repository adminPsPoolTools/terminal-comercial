@extends('layouts.app')
@section('title','Artículos') @section('page-title','Artículos')
@section('content')
<div class="space-y-4">
  <x-filtros id="filtros-articulos" :plegable="false">
    <x-filtro label="Buscar artículo" for="inp-busq" ancho="flex">
      <input id="inp-busq" type="search" class="form-input" placeholder="Código, descripción, EAN o referencia…" enterkeyhint="search" autocomplete="off">
    </x-filtro>
    <button id="btn-buscar" type="button" onclick="buscar()" class="btn btn-primary w-full sm:w-auto justify-center min-h-[40px]">@include('partials.icon',['name'=>'search']) Buscar</button>
  </x-filtros>
  <div id="div-articulos" class="crm-card"><x-vacio>Introduce un término de búsqueda.</x-vacio></div>
</div>
@endsection
@push('scripts')
<script>
// bloque: la API devuelve los artículos de 100 en 100; dentro, tablas.js los pagina de 10 en 10
var ultima = { q: '', bloque: 1 };
function buscar(bloque, final) {
  var q = bloque ? ultima.q : $.trim($('#inp-busq').val());
  bloque = bloque || 1;
  if (!q) { $('#inp-busq').focus(); return; }
  ultima = { q: q, bloque: bloque };
  var btn = document.getElementById('btn-buscar'); btn.disabled = true;
  $('#div-articulos').html(CRM.cargando());
  $.get('{{ route("articulos.list") }}', { busqueda: q, pagina: bloque, final: final ? 1 : 0 }, function (html) {
    $('#div-articulos').html(html); btn.disabled = false; CRM.tablas(); Articulos.iniciar();
  }).fail(function () {
    $('#div-articulos').html('<div class="empty-state">Error al cargar artículos. Inténtalo de nuevo.</div>'); btn.disabled = false;
  });
}
$('#div-articulos').on('crm:bloque', function (e) { var d = e.originalEvent.detail; buscar(ultima.bloque + d, d < 0); });
$('#inp-busq').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); buscar(); } });

/* Precio, foto y disponibilidad por fila */
var Articulos = (function () {
  var URL_RESUMEN = @json(route('articulos.resumen', ['codigo' => '__C__'])),
      URL_FOTO    = @json(route('articulos.foto', ['codigo' => '__C__'])),
      URL_DISP    = @json(route('articulos.disponibilidad', ['codigo' => '__C__'])),
      cache = {}, cola = [], activas = 0, MAX = 3, observador = null;
  var url = function (plantilla, codigo) { return plantilla.replace('__C__', encodeURIComponent(codigo)); };
  var esc = function (s) { return $('<div>').text(s == null ? '' : s).html(); };

  // Miniatura: se pide directamente (no depende del precio). Si no hay foto, queda el icono gris.
  function foto(fila) {
    var img = new Image(), $f = $(fila);
    img.alt = ''; img.decoding = 'async'; img.className = 'max-h-full max-w-full object-contain';
    img.onload = function () { $f.find('[data-foto]').removeClass('text-slate-300').addClass('bg-white p-0.5').empty().append(img); };
    img.src = url(URL_FOTO, fila.getAttribute('data-articulo'));
  }

  function pintarResumen(codigo, r) {
    $('[data-articulo]').filter(function () { return this.getAttribute('data-articulo') === codigo; }).each(function () {
      $(this).find('[data-precio]').html(r && r.precio ? esc(r.precio) : '<span class="text-xs font-normal text-slate-400">Sin precio</span>');
    });
  }
  function siguiente() {
    while (activas < MAX && cola.length) {
      (function (codigo) {
        activas++;
        $.getJSON(url(URL_RESUMEN, codigo)).done(function (r) { cache[codigo] = r; pintarResumen(codigo, r); })
          .fail(function () { cache[codigo] = null; pintarResumen(codigo, null); })
          .always(function () { activas--; siguiente(); });
      })(cola.shift());
    }
  }
  function precio(fila) { if (!fila.hasAttribute('data-con-precio')) pedir(fila.getAttribute('data-articulo')); }   // si ya vino con el listado, no se pide
  function pedir(codigo) {
    if (codigo in cache) { if (cache[codigo] !== 'pendiente') pintarResumen(codigo, cache[codigo]); return; }
    cache[codigo] = 'pendiente'; cola.push(codigo); siguiente();
  }

  var COLORES = { disponible: 'text-green-700', fecha: 'text-amber-700', consultar: 'text-slate-600' };
  var ICONOS  = { disponible: '●', fecha: '◐', consultar: '○' };
  function disponibilidad(input) {
    var $f = $(input).closest('[data-articulo]'), $d = $f.find('[data-disp]'), codigo = $f.attr('data-articulo');
    var n = parseFloat(String(input.value).replace(',', '.'));
    if (!(n > 0)) { $d.attr('class', 'min-w-0 flex-1 lg:min-w-[11rem] lg:max-w-[18rem] text-xs text-slate-400').text('Escribe una cantidad para ver la disponibilidad'); return; }
    var peticion = ($f.data('peticion') || 0) + 1; $f.data('peticion', peticion);
    $d.attr('class', 'min-w-0 flex-1 lg:min-w-[11rem] lg:max-w-[18rem] text-xs text-slate-500').html('<span class="spinner mr-1 align-middle"></span> Consultando…');
    $.getJSON(url(URL_DISP, codigo), { unidades: n }).done(function (r) {
      if ($f.data('peticion') !== peticion) return;   // ya se ha cambiado la cantidad
      $d.attr('class', 'min-w-0 flex-1 lg:min-w-[11rem] lg:max-w-[18rem] text-xs font-semibold ' + (COLORES[r.estado] || 'text-slate-700'))
        .attr('title', JSON.stringify(r.gesplanet))
        .html('<span aria-hidden="true">' + (ICONOS[r.estado] || '') + '</span> ' + esc(r.texto) +
              (r.extra ? '<span class="block font-normal text-slate-500">' + esc(r.extra) + '</span>' : ''));
    }).fail(function (x) {
      if ($f.data('peticion') !== peticion) return;
      $d.attr('class', 'min-w-0 flex-1 lg:min-w-[11rem] lg:max-w-[18rem] text-xs text-red-600').text((x.responseJSON && x.responseJSON.mensaje) || 'No se pudo consultar la disponibilidad.');
    });
  }

  function iniciar() {
    if (observador) observador.disconnect();
    var filas = document.querySelectorAll('#div-articulos [data-articulo]');
    // Solo las filas visibles (la tarjeta en móvil o la fila de tabla en escritorio) piden su precio y foto
    if ('IntersectionObserver' in window) {
      observador = new IntersectionObserver(function (entradas) {
        entradas.forEach(function (e) {
          if (e.isIntersecting) { observador.unobserve(e.target); foto(e.target); precio(e.target); }
        });
      }, { rootMargin: '200px' });
      filas.forEach(function (f) { observador.observe(f); });
    } else {
      filas.forEach(function (f) { if (f.offsetParent) { foto(f); precio(f); } });
    }
    var espera;
    $('#div-articulos').off('.disp')
      .on('input.disp', '[data-cantidad]', function () { var i = this; clearTimeout(espera); espera = setTimeout(function () { disponibilidad(i); }, 450); })
      .on('keydown.disp', '[data-cantidad]', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(espera); disponibilidad(this); } });
  }
  return { iniciar: iniciar };
})();
</script>
@endpush
