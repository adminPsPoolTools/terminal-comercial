@extends('layouts.app')
@section('title','Listados') @section('page-title','Listados e Informes')
@section('content')
<div class="space-y-4">

  {{-- Date range global --}}
  <x-filtros id="filtros-listados">
      <div class="filter-group w-full sm:w-auto"><label class="form-label">Fecha desde</label><input id="inp-desde" type="date" class="form-input" value="{{ date('Y-m-01') }}" style="min-width:140px"></div>
      <div class="filter-group w-full sm:w-auto"><label class="form-label">Fecha hasta</label><input id="inp-hasta" type="date" class="form-input" value="{{ date('Y-m-t') }}" style="min-width:140px"></div>
  </x-filtros>

  {{-- Listado cards grid --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

    @php
      // Títulos y endpoints en ListadosController::LISTADOS
      $iconos = [
        'ventas-clientes' => 'list', 'ventas-secciones' => 'package', 'clientes-nuevos' => 'users',
        'ventas-provincias' => 'target', 'ranking-ventas' => 'dollar', 'ranking-visitas' => 'briefcase',
        'control-visitas' => 'calendar', 'facturas-clientes' => 'file-text',
      ];
      $tarjetas = [];
      foreach ($listados as $slug => $def) {
        $tarjetas[] = ['label' => $def['titulo'], 'icon' => $iconos[$slug] ?? 'list', 'url' => route('listados.ver', $slug)];
      }
      $tarjetas[] = ['label' => 'Listado clientes', 'icon' => 'users', 'url' => route('listados.clientes')];
    @endphp

    @foreach($tarjetas as $l)
    <div class="crm-card p-5 hover:shadow-md transition-shadow">
      <div class="flex items-start gap-3 mb-3">
        <div class="p-2 bg-marca-50 rounded-lg text-marca-700">
          @include('partials.icon', ['name' => $l['icon']])
        </div>
        <h3 class="font-head font-semibold text-sm text-slate-800 leading-snug flex-1">{{ $l['label'] }}</h3>
      </div>
      <div class="flex gap-2">
        <button onclick="cargarListado('{{ $l['url'] }}', 'mensual', this)"
                class="btn btn-secondary btn-sm flex-1">Mensual</button>
        <button onclick="cargarListado('{{ $l['url'] }}', 'anual', this)"
                class="btn btn-secondary btn-sm flex-1">Anual</button>
      </div>
    </div>
    @endforeach

  </div>

  {{-- Results area --}}
  <div id="div-listado" class="crm-card hidden">
    <div class="flex items-center justify-between p-4 border-b border-slate-100">
      <h3 id="listado-title" class="font-head font-semibold text-slate-800"></h3>
      <button onclick="$('#div-listado').addClass('hidden')" class="-m-2 flex h-11 w-11 shrink-0 items-center justify-center text-slate-400 hover:text-slate-600" aria-label="Cerrar listado">
        @include('partials.icon', ['name'=>'x'])
      </button>
    </div>
    <div id="div-listado-content" class="p-1"></div>
  </div>

</div>
@endsection

@push('scripts')
<script>
function cargarListado(url, tipo, btn) {
  $('#div-listado').removeClass('hidden');
  $('#listado-title').text($(btn).closest('.crm-card').find('h3').text() + ' · ' + tipo);
  $('#div-listado-content').html('<div class="flex items-center justify-center gap-3 py-10 text-slate-400 text-sm"><span class="spinner"></span> Cargando ' + tipo + '...</div>');
  document.getElementById('div-listado').scrollIntoView({behavior:'smooth'});
  $.get(url, { fecha_desde: $('#inp-desde').val(), fecha_hasta: $('#inp-hasta').val(), tipo: tipo },
        function(html) { $('#div-listado-content').html(html); })
   .fail(function() { $('#div-listado-content').html('<div class="empty-state">Error al cargar el listado.</div>'); });
}
</script>
@endpush
