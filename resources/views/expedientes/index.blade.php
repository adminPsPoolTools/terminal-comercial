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
    <x-filtro label="Provincia" for="sel-prov">
      <select id="sel-prov" class="form-select">
        <option value="">Todas</option>
        @foreach($provincias as $p)<option value="{{ $p->CODIGO ?? '' }}">{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? '' }}</option>@endforeach
      </select>
    </x-filtro>
    <x-filtro label="Población" for="sel-pob">
      <select id="sel-pob" class="form-select"><option value="">Todas</option></select>
    </x-filtro>
    <x-filtro label="Com. asignado" for="sel-com">
      <select id="sel-com" class="form-select">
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
function buscar(){
  var btn=document.getElementById('btn-buscar'); btn.disabled=true;
  $('#div-exp').html(CRM.cargando());
  $.get('{{ route("expedientes.list") }}',{fecha_desde:$('#inp-fecha').val(),descripcion:$('#inp-desc').val(),estado:$('#sel-estado').val(),provincia:$('#sel-prov').val(),poblacion:$('#sel-pob').val(),com_asig:$('#sel-com').val(),cliente_presu:$('#inp-cpresu').val(),cliente_asign:$('#inp-casig').val()},function(html){$('#div-exp').html(html);btn.disabled=false;})
   .fail(function(){$('#div-exp').html('<div class="empty-state">Error al cargar expedientes.</div>');btn.disabled=false;});
}
// Intro en un campo de texto = buscar
$('#filtros-expedientes').on('keydown','input[type=text]',function(e){ if(e.key==='Enter'){ e.preventDefault(); $('#btn-buscar').click(); } });
$('#sel-prov').change(function(){
  $('#sel-pob').html('<option value="">Todas</option>');
  if(!$(this).val()) return;
  $.get('{{ route("presupuestos.poblaciones") }}',{provincia:$(this).val()},function(html){$('#sel-pob').html(html);});
});
$(function(){buscar();});
</script>
@endpush
