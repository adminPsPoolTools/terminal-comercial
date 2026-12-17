@extends('layouts.app')
@section('title','Pedidos') @section('page-title','Pedidos')
@section('content')
<div class="space-y-4">
  <x-filtros id="filtros-pedidos" :plegable="false">
      <div class="filter-group w-full sm:w-auto"><label class="form-label">Fecha desde</label><input id="inp-fecha" type="date" class="form-input" value="{{ date('Y-01-01') }}" style="min-width:140px"></div>
      <div class="filter-group w-full sm:w-auto"><label class="form-label" for="sel-servido">Servido</label>
        <select id="sel-servido" class="form-select" style="min-width:170px">
          <option value="">Todos</option>
          <option value="1" selected>Servido nada + parcial</option>
          <option value="2">Servido nada</option>
          <option value="3">Servido parcial</option>
          <option value="4">Servido total</option>
        </select></div>
      <button id="btn-buscar" data-filtros-buscar onclick="buscar()" class="btn btn-primary shrink-0 self-end">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
  </x-filtros>
  <div id="div-pedidos" class="crm-card"><div class="flex items-center justify-center gap-3 py-16 text-slate-400 text-sm"><span class="spinner"></span> Cargando...</div></div>
</div>
@endsection
@push('scripts')
<script>
var peticion = null;
function buscar() {
  if (peticion) peticion.abort();   // si se cambia el filtro deprisa, solo cuenta la última búsqueda
  var btn = document.getElementById('btn-buscar');
  btn.disabled = true;
  $('#div-pedidos').html(CRM.cargando());
  var esta = peticion = $.get('{{ route("pedidos.list") }}', { fecha_desde: $('#inp-fecha').val(), estado_servido: $('#sel-servido').val() })
    .done(function (html) { $('#div-pedidos').html(html); })
    .fail(function (x, motivo) {
      if (motivo !== 'abort') $('#div-pedidos').html('<div class="empty-state">Error al cargar pedidos. Inténtalo de nuevo.</div>');
    })
    .always(function () { if (peticion === esta) { peticion = null; btn.disabled = false; } });
}
$('#sel-servido').on('change', buscar);
// Al teclear la fecha, el navegador avisa con años a medias (0002, 0020…): se espera a que esté completa
var esperaFecha = null;
$('#inp-fecha').on('change', function () {
  clearTimeout(esperaFecha);
  if (this.value && this.value < '1990') return;
  esperaFecha = setTimeout(buscar, 400);
});
$(function(){buscar();});
</script>
@endpush
