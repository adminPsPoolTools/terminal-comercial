@extends('layouts.app')

@section('title', 'Agenda')
@section('page-title', 'Agenda')

@section('content')
<div class="space-y-4">

  @if($preset['texto'])
    {{-- Filtro aplicado desde un globo del menú --}}
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-4 py-2.5 text-sm {{ request('filtro') === 'alarmas' ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
      <span class="flex items-center gap-2 font-semibold">
        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ request('filtro') === 'alarmas' ? 'bg-red-500' : 'bg-amber-400' }}" aria-hidden="true"></span>
        {{ $preset['texto'] }} · no realizadas
      </span>
      <a href="{{ route('agenda.index', ['filtro' => 'todas']) }}" class="inline-flex min-h-[36px] items-center font-semibold underline underline-offset-2 hover:no-underline">Quitar filtro</a>
    </div>
  @endif

  {{-- Filtros (en móvil y tablet se pliegan tras el botón "Filtros" para que se vean los resultados) --}}
  <div class="crm-card p-4">
    <button type="button" id="btn-filtros" onclick="toggleFiltros()" aria-expanded="false" aria-controls="filtros-agenda"
            class="lg:hidden w-full min-h-[40px] flex items-center justify-between text-sm font-semibold text-slate-700">
      <span class="flex items-center gap-2">@include('partials.icon', ['name'=>'search']) Filtros</span>
      <span id="filtros-flecha" class="text-slate-400 transition-transform">▾</span>
    </button>
    <div id="filtros-agenda" class="hidden lg:flex flex-wrap gap-3 items-end mt-3 lg:mt-0">

      <div class="filter-group w-full sm:w-auto">
        <label class="form-label">Fecha desde</label>
        {{-- Selector de calendario; el navegador lo muestra como dd/mm/aaaa y envía aaaa-mm-dd --}}
        <input id="inp-fecha" type="date" class="form-input"
               value="2000-01-01" style="min-width:150px">
      </div>

      <div class="filter-group w-full sm:w-auto sm:flex-1" style="min-width:160px">
        <label class="form-label">Título / descripción</label>
        <input id="inp-titulo" type="text" class="form-input" placeholder="Buscar...">
      </div>

      <div class="filter-group w-full sm:w-auto">
        <label class="form-label">Alarma</label>
        <select id="sel-alarma" class="form-select" style="min-width:130px">
          <option value="" @selected($preset['con_alarma'] === '')>Todos</option>
          <option value="S" @selected($preset['con_alarma'] === 'S')>Con alarma</option>
          <option value="N" @selected($preset['con_alarma'] === 'N')>Sin alarma</option>
        </select>
      </div>

      <div class="filter-group w-full sm:w-auto">
        <label class="form-label">Recordatorio</label>
        <select id="sel-recordatorio" class="form-select" style="min-width:150px">
          <option value="" @selected($preset['recordatorio'] === '')>Todos</option>
          <option value="S" @selected($preset['recordatorio'] === 'S')>Con recordatorio</option>
          <option value="N" @selected($preset['recordatorio'] === 'N')>Sin recordatorio</option>
        </select>
      </div>

      <div class="filter-group w-full sm:w-auto">
        <label class="form-label">Realizado</label>
        <select id="sel-realizado" class="form-select" style="min-width:140px">
          <option value="N" @selected($preset['realizado'] === 'N')>No realizados</option>
          <option value="" @selected($preset['realizado'] === '')>Todos</option>
          <option value="S" @selected($preset['realizado'] === 'S')>Realizados</option>
        </select>
      </div>

      <div class="filter-group w-full sm:w-auto">
        <label class="form-label">Estado / Expediente</label>
        <select id="sel-estado" class="form-select" style="min-width:160px">
          <option value="">Todos</option>
          @foreach($estados as $e)
            <option value="{{ $e->ESTADO_AGENDA_ASOCIADO ?? '' }}">{{ $e->DESCRIPCION ?? '' }}</option>
          @endforeach
        </select>
      </div>

      @if(in_array(session('comercial_id'), config('crm.admin_comerciales')))
      <div class="filter-group w-full sm:w-auto">
        <label class="form-label">Usuario</label>
        <select id="sel-usuario" class="form-select" style="min-width:160px">
          @foreach($usuarios as $u)
            <option value="{{ $u->CODIGO }}"
              {{ $u->CODIGO == session('comercial_id') ? 'selected' : '' }}>
              {{ strtoupper($u->NOMBRE ?? '') }}
            </option>
          @endforeach
        </select>
      </div>
      @endif

      <button id="btn-buscar" onclick="buscarAgenda()"
              class="btn btn-primary shrink-0 self-end">
        @include('partials.icon', ['name'=>'refresh'])
        Refrescar
      </button>

    </div>
  </div>

  {{-- Results --}}
  <div id="div-agenda" class="crm-card">
    <div class="flex items-center justify-center gap-3 py-16 text-slate-400 text-sm">
      <span class="spinner"></span> Cargando...
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
var _com = {{ session('comercial_id') }};

// Móvil y tablet: mostrar/ocultar filtros. En ≥1024px siempre visibles (lg:flex).
function toggleFiltros(abrir) {
  var f = document.getElementById('filtros-agenda');
  var abierto = typeof abrir === 'boolean' ? abrir : f.classList.contains('hidden');
  f.classList.toggle('hidden', !abierto);
  f.classList.toggle('flex', abierto);
  document.getElementById('btn-filtros').setAttribute('aria-expanded', abierto);
  document.getElementById('filtros-flecha').style.transform = abierto ? 'rotate(180deg)' : '';
}

function buscarAgenda() {
  // En móvil, al buscar se pliegan los filtros para dejar a la vista los resultados
  if (window.innerWidth < 1024) toggleFiltros(false);
  var btn = document.getElementById('btn-buscar');
  btn.disabled = true;
  $('#div-agenda').html('<div class="flex items-center justify-center gap-3 py-16 text-slate-400 text-sm"><span class="spinner"></span> Cargando...</div>');

  $.get('{{ route("agenda.list") }}', {
    fecha_desde:   $('#inp-fecha').val(),
    titulo:        $('#inp-titulo').val(),
    con_alarma:    $('#sel-alarma').val(),
    recordatorio:  $('#sel-recordatorio').val(),
    realizado:     $('#sel-realizado').val(),
    estado:        $('#sel-estado').val(),
    usuario:       $('#sel-usuario').val() || _com,
  }, function(html) {
    $('#div-agenda').html(html);
    btn.disabled = false;
  }).fail(function() {
    $('#div-agenda').html('<div class="empty-state">Error al cargar la agenda. Inténtalo de nuevo.</div>');
    btn.disabled = false;
  });
}

$(function() { buscarAgenda(); });
</script>
@endpush
