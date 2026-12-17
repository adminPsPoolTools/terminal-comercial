@extends('layouts.app')
@section('title','Incidencias SAT') @section('page-title','Incidencias SAT')
@section('content')
<div class="space-y-4">
  <x-filtros id="filtros-incidencias">
    {{-- Por defecto, desde el 1 de enero del año en curso --}}
    <x-filtro label="Fecha desde" for="inp-fecha"><input id="inp-fecha" type="date" class="form-input" value="{{ date('Y') }}-01-01"></x-filtro>
    <x-filtro label="Estado" for="sel-estado">
      <select id="sel-estado" class="form-select">
        <option selected>Todos</option>
        @foreach($estados as $e)<option>{{ $e->ESTADO ?? '' }}</option>@endforeach
      </select>
    </x-filtro>
    <button id="btn-buscar" type="button" data-filtros-buscar onclick="buscar()" class="btn btn-primary w-full sm:w-auto min-h-[40px] justify-center">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
  </x-filtros>
  <div id="div-inc" class="crm-card"><x-cargando /></div>
</div>
@endsection
@push('scripts')
<script>
function buscar() {
  CRM.listado('#div-inc', '{{ route("incidencias.list") }}', { fecha_desde: $('#inp-fecha').val(), estado: $('#sel-estado').val() },
    'Error al cargar incidencias. Inténtalo de nuevo.');
}
CRM.autoFiltros('filtros-incidencias', buscar);
$(function(){buscar();});
</script>
@endpush
