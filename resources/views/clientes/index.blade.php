@extends('layouts.app')
@section('title','Clientes') @section('page-title','Clientes')
@section('content')
<div class="space-y-4">
  {{-- Acción principal siempre a mano en móvil/tablet --}}
  <a href="{{ route('clientes.crear') }}" class="btn btn-primary w-full justify-center min-h-[44px] lg:hidden">@include('partials.icon',['name'=>'plus']) Nuevo cliente</a>

  <x-filtros id="filtros-clientes">
      {{-- data-buscable: selector con buscador dentro de la lista (public/js/selector.js) --}}
      <div class="filter-group w-full sm:flex-1 lg:max-w-xs"><label class="form-label" for="sel-cat">Categoría</label>
        <select id="sel-cat" class="form-select" data-buscable>
          <option value="">Todas</option>
          @foreach($categorias as $c)<option value="{{ $c->CODIGO }}">{{ $c->DESCRIPCIONCATEGORIA }}</option>@endforeach
        </select></div>
      <div class="filter-group w-full sm:flex-1 lg:max-w-xs"><label class="form-label" for="sel-prov">Provincia</label>
        <select id="sel-prov" class="form-select" data-buscable>
          <option value="">Todas</option>
          @foreach($provincias as $p)<option value="{{ $p->CODIGO ?? '' }}">{{ $p->DESCRIPCION ?? $p->PROVINCIA ?? '' }}</option>@endforeach
        </select></div>
      <div class="filter-group w-full sm:flex-1 lg:max-w-xs"><label class="form-label" for="sel-pob">Población</label>
        <select id="sel-pob" class="form-select" data-buscable data-vacio="Elige antes una provincia.">
          <option value="">Todas</option>
        </select></div>
      <button id="btn-buscar" data-filtros-buscar onclick="buscar()" class="btn btn-primary shrink-0 self-end">@include('partials.icon',['name'=>'search']) Buscar</button>
      <a href="{{ route('clientes.crear') }}" class="hidden lg:inline-flex btn btn-secondary shrink-0 self-end">@include('partials.icon',['name'=>'plus']) Nuevo cliente</a>
  </x-filtros>
  <div id="div-clientes" class="crm-card"><div class="flex items-center justify-center gap-3 py-16 text-slate-400 text-sm"><span class="spinner"></span> Cargando...</div></div>
</div>
@endsection
@push('scripts')
<script>
function buscar(){
  var btn=document.getElementById('btn-buscar'); btn.disabled=true;
  $('#div-clientes').html('<div class="flex items-center justify-center gap-3 py-16 text-slate-400 text-sm"><span class="spinner"></span> Cargando...</div>');
  $.get('{{ route("clientes.list") }}',{categoria:$('#sel-cat').val(),provincia:$('#sel-prov').val(),poblacion:$('#sel-pob').val()},function(html){$('#div-clientes').html(html);btn.disabled=false;})
   .fail(function(){$('#div-clientes').html('<div class="empty-state">Error al cargar clientes.</div>');btn.disabled=false;});
}
$('#sel-prov').change(function(){
  $('#sel-pob').html('<option value="">Todas</option>');
  var prov=$(this).val(); if(!prov) return;
  $.get('{{ route("presupuestos.poblaciones") }}',{provincia:prov},function(html){if($('#sel-prov').val()===prov)$('#sel-pob').html(html);});
});
$(function(){ buscar(); });
</script>
@endpush
