@extends('layouts.app')
@section('title','Gastos') @section('page-title','Gastos')
@section('content')
<div class="space-y-4">
  @if(session('ok'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('ok') }}</div>
  @endif

  {{-- Acción principal siempre a mano en móvil y tablet --}}
  <a href="{{ route('gastos.crear') }}" class="btn btn-primary w-full justify-center min-h-[44px] lg:hidden">@include('partials.icon',['name'=>'plus']) Nuevo gasto</a>

  <x-filtros id="filtros-gastos">
    {{-- Por defecto, el mes natural en curso --}}
    <x-filtro label="Fecha desde" for="inp-desde"><input id="inp-desde" type="date" class="form-input" value="{{ date('Y-m-01') }}"></x-filtro>
    <x-filtro label="Fecha hasta" for="inp-hasta"><input id="inp-hasta" type="date" class="form-input" value="{{ date('Y-m-t') }}"></x-filtro>
    <x-filtro label="Comentario" for="inp-comentario" ancho="flex"><input id="inp-comentario" type="text" class="form-input" placeholder="Buscar..." enterkeyhint="search"></x-filtro>
    <x-filtro label="Tipo de gasto" for="sel-tipo">
      <select id="sel-tipo" class="form-select">
        <option value="0">Todos</option>
        @foreach($tiposGasto as $t)<option value="{{ $t->CODIGO }}">{{ $t->DESCRIPCION }}</option>@endforeach
      </select>
    </x-filtro>
    <x-filtro label="Medio de pago" for="sel-medio">
      <select id="sel-medio" class="form-select">
        <option value="0">Todos</option>
        @foreach($mediosCobro as $m)<option value="{{ $m->CODIGO }}">{{ $m->DESCRIPCION }}</option>@endforeach
      </select>
    </x-filtro>
    <x-filtro label="Pagado" for="sel-pagado">
      {{-- La API entiende "1" = pagado y cualquier otro valor = no pagado ("0" = todos) --}}
      <select id="sel-pagado" class="form-select">
        <option value="0">Todos</option>
        <option value="1">Sí</option>
        <option value="2">No</option>
      </select>
    </x-filtro>
    <div class="flex w-full sm:w-auto gap-2">
      <button id="btn-buscar" type="button" onclick="buscar()" data-filtros-buscar class="btn btn-primary flex-1 sm:flex-none justify-center min-h-[40px]">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
      <a href="{{ route('gastos.crear') }}" class="hidden lg:inline-flex btn btn-secondary justify-center min-h-[40px]">@include('partials.icon',['name'=>'plus']) Nuevo gasto</a>
    </div>
  </x-filtros>

  <div id="div-gastos" class="crm-card"><x-cargando /></div>
</div>
@endsection
@push('scripts')
<script>
function buscar(){
  var btn=document.getElementById('btn-buscar'); btn.disabled=true;
  $('#div-gastos').html(CRM.cargando());
  $.get('{{ route("gastos.list") }}',{fecha_desde:$('#inp-desde').val(),fecha_hasta:$('#inp-hasta').val(),comentario:$('#inp-comentario').val(),tipo_gasto:$('#sel-tipo').val(),medio_cobro:$('#sel-medio').val(),pagado:$('#sel-pagado').val()},function(html){$('#div-gastos').html(html);btn.disabled=false;})
   .fail(function(){$('#div-gastos').html('<div class="empty-state">Error al cargar gastos. Inténtalo de nuevo.</div>');btn.disabled=false;});
}
$('#filtros-gastos').on('keydown','input[type=text]',function(e){ if(e.key==='Enter'){ e.preventDefault(); $('#btn-buscar').click(); } });
$(function(){buscar();});
</script>
@endpush
