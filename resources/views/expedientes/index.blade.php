{{-- EXPEDIENTES INDEX — pantalla de referencia de los componentes <x-filtros>, <x-filtro>, <x-cargando> --}}
@extends('layouts.app')
@section('title','Expedientes') @section('page-title','Expedientes')
@section('content')
<div class="space-y-4">
  <x-filtros id="filtros-expedientes">
    <x-filtro label="Fecha desde" for="inp-fecha">
      <input id="inp-fecha" type="date" class="form-input" value="{{ date('Y-m-d', strtotime('-1 month')) }}">
    </x-filtro>
    <x-filtro label="Descripción" for="inp-desc" ancho="flex">
      <input id="inp-desc" type="text" class="form-input" placeholder="Buscar..." enterkeyhint="search">
    </x-filtro>
    <x-filtro label="Estado" for="sel-estado">
      <select id="sel-estado" class="form-select">
        <option value="0">Todos</option>
        @foreach($estados as $e)<option value="{{ $e->CODIGO ?? '' }}">{{ $e->DESCRIPCION ?? '' }}</option>@endforeach
      </select>
    </x-filtro>
    <x-filtro label="Provincia" for="sel-prov" class="sm:!w-44">
      <select id="sel-prov" class="form-select" data-buscable>
        <option value="">Todas</option>
        @foreach($provincias as $p)<option value="{{ $p->CODIGO ?? '' }}">{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? '' }}</option>@endforeach
      </select>
    </x-filtro>
    <x-filtro label="Población" for="sel-pob" class="sm:!w-44">
      <select id="sel-pob" class="form-select" data-buscable data-vacio="Elige antes una provincia."><option value="">Todas</option></select>
    </x-filtro>
    <x-filtro label="Com. asignado" for="sel-com" class="sm:!w-44">
      <select id="sel-com" class="form-select" data-buscable>
        <option value="0">Todos</option>
        @foreach($vendedores as $v)<option value="{{ $v->CODIGO }}">{{ $v->NOMBRE }}</option>@endforeach
      </select>
    </x-filtro>
    <x-filtro label="Cliente presup." for="inp-cpresu">
      <input id="inp-cpresu" type="text" class="form-input" placeholder="Cliente..." enterkeyhint="search">
    </x-filtro>
    <x-filtro label="Cliente asig." for="inp-casig">
      <input id="inp-casig" type="text" class="form-input" placeholder="Cliente..." enterkeyhint="search">
    </x-filtro>
    <div class="flex w-full sm:w-auto gap-2">
      <button id="btn-buscar" type="button" onclick="buscar()" data-filtros-buscar class="btn btn-primary flex-1 sm:flex-none justify-center min-h-[40px]">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
      {{-- Alta de expedientes pendiente de migrar del sistema antiguo --}}
      <button type="button" disabled title="Pendiente de migrar del sistema antiguo" class="btn btn-secondary flex-1 sm:flex-none justify-center min-h-[40px] opacity-50 cursor-not-allowed">@include('partials.icon',['name'=>'plus']) Nueva entrada</button>
    </div>
  </x-filtros>

  <div id="div-exp" class="crm-card"><x-cargando /></div>
</div>
@endsection
@push('scripts')
<script>
function buscar() {
  CRM.listado('#div-exp', '{{ route("expedientes.list") }}', {
    fecha_desde: $('#inp-fecha').val(), descripcion: $('#inp-desc').val(), estado: $('#sel-estado').val(),
    provincia: $('#sel-prov').val(), poblacion: $('#sel-pob').val(), com_asig: $('#sel-com').val(),
    cliente_presu: $('#inp-cpresu').val(), cliente_asign: $('#inp-casig').val()
  }, 'Error al cargar expedientes. Inténtalo de nuevo.');
}
CRM.provinciaPoblacion('#sel-prov', '#sel-pob');
CRM.autoFiltros('filtros-expedientes', buscar);
$(function(){buscar();});
</script>
@endpush
