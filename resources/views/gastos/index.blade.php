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
    <x-filtro label="Documento" for="sel-documento">
      <select id="sel-documento" class="form-select">
        <option value="T">Todos</option>
        <option value="S">Con documento</option>
        <option value="N">Sin documento</option>
      </select>
    </x-filtro>
    <div class="flex w-full sm:w-auto gap-2">
      <button id="btn-buscar" type="button" onclick="buscar(true)" data-filtros-buscar class="btn btn-primary flex-1 sm:flex-none justify-center min-h-[40px]">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
      <a href="{{ route('gastos.crear') }}" class="hidden lg:inline-flex btn btn-secondary justify-center min-h-[40px]">@include('partials.icon',['name'=>'plus']) Nuevo gasto</a>
    </div>
  </x-filtros>

  <div id="div-gastos" class="crm-card"><x-cargando /></div>
</div>
@endsection
@push('scripts')
<script>
// refrescar = true: vuelve a preguntar a la API en vez de usar lo guardado hace unos minutos
function buscar(refrescar) {
  CRM.listado('#div-gastos', '{{ route("gastos.list") }}', {
    fecha_desde: $('#inp-desde').val(), fecha_hasta: $('#inp-hasta').val(), comentario: $('#inp-comentario').val(),
    tipo_gasto: $('#sel-tipo').val(), medio_cobro: $('#sel-medio').val(), documento: $('#sel-documento').val(),
    refrescar: refrescar === true ? 1 : 0
  }, 'Error al cargar gastos. Inténtalo de nuevo.');
}
CRM.autoFiltros('filtros-gastos', buscar);
$(function(){buscar();});
</script>
@endpush
