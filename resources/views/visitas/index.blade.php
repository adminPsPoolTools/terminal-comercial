@extends('layouts.app')
@section('title', 'Visitas comerciales')
@section('page-title', 'Visitas comerciales')

@section('content')
<div class="space-y-4">
  @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('success') }}</div>
  @endif

  <a href="{{ route('visitas.crear') }}" class="btn btn-primary w-full justify-center min-h-[44px] lg:hidden">@include('partials.icon',['name'=>'plus']) Nueva visita</a>

  {{-- Tipo de visita: por defecto, todas --}}
  <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3" role="group" aria-label="Tipo de visita">
    @foreach(['' => 'Todas'] + \App\Http\Controllers\VisitasController::TIPOS as $clave => $texto)
      <button type="button" data-tipo="{{ $texto === 'Todas' ? '' : $texto }}" aria-pressed="{{ $clave === '' ? 'true' : 'false' }}"
              class="min-w-0 rounded-xl border border-slate-200 bg-white p-3 text-left shadow-sm transition-colors hover:border-marca-500 aria-pressed:border-marca-700 aria-pressed:bg-marca-50 sm:p-4">
        <span class="block truncate text-[11px] font-semibold text-slate-500 sm:text-xs">{{ $texto === 'Todas' ? 'Todas' : $texto . 's' }}</span>
        <span data-cuenta class="block font-head text-2xl font-bold text-marca-900">–</span>
      </button>
    @endforeach
  </div>

  <x-filtros id="filtros-visitas">
    <x-filtro label="Fecha desde" for="inp-desde"><input id="inp-desde" type="date" class="form-input" value="{{ date('Y-m-01') }}"></x-filtro>
    <x-filtro label="Fecha hasta" for="inp-hasta"><input id="inp-hasta" type="date" class="form-input"></x-filtro>
    @if($esAdmin)
      <x-filtro label="Comercial" for="sel-comercial">
        <select id="sel-comercial" class="form-select" data-buscable>
          <option value="0">Todos</option>
          @foreach($usuarios as $u)
            <option value="{{ $u->CODIGO ?? '' }}" @selected((int) ($u->CODIGO ?? 0) === (int) session('comercial_id'))>{{ $u->NOMBRE ?? $u->CODIGO ?? '' }}</option>
          @endforeach
        </select>
      </x-filtro>
    @endif
    {{-- Estos se rellenan con lo que hay en el listado y filtran sin recargar --}}
    @foreach(['cliente' => ['Cliente', 'Todos'], 'motivo' => ['Motivo', 'Todos']] as $campo => [$texto, $todos])
      <x-filtro :label="$texto" for="sel-{{ $campo }}">
        <select id="sel-{{ $campo }}" data-campo="{{ $campo }}" class="form-select" data-buscable><option value="">{{ $todos }}</option></select>
      </x-filtro>
    @endforeach
    <button id="btn-limpiar" type="button" class="btn btn-secondary w-full sm:w-auto min-h-[40px] justify-center">Limpiar filtros</button>
    <button id="btn-buscar" type="button" data-filtros-buscar onclick="buscar()" class="btn btn-primary w-full sm:w-auto min-h-[40px] justify-center">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
    <a href="{{ route('visitas.crear') }}" class="hidden lg:inline-flex btn btn-secondary min-h-[40px]">@include('partials.icon',['name'=>'plus']) Nueva visita</a>
  </x-filtros>

  <div id="div-visitas" class="crm-card"><x-cargando /></div>
</div>
@endsection

@push('scripts')
<script>
var Visitas = (function () {
  var tipo = '', $campos = $('#filtros-visitas [data-campo]');
  function tabla() { return document.querySelector('#div-visitas table'); }
  function filas() { var t = tabla(); return t ? Array.prototype.slice.call(t.tBodies[0].rows) : []; }

  // Opciones de cada desplegable = valores del listado. Se conserva lo elegido si sigue existiendo.
  function opciones() {
    $campos.each(function () {
      var campo = this.dataset.campo, antes = this.value, valores = {}, sel = this, todos = this.options[0];
      filas().forEach(function (tr) { if (tr.dataset[campo]) valores[tr.dataset[campo]] = 1; });
      this.textContent = ''; this.appendChild(todos);
      Object.keys(valores).sort(function (a, b) { return a.localeCompare(b, 'es'); }).forEach(function (v) {
        sel.appendChild(new Option(v, v, false, v === antes));
      });
    });
  }
  function filtrar() {
    var n = {};
    filas().forEach(function (tr) {
      var d = tr.dataset, ok = $campos.toArray().every(function (s) { return !s.value || d[s.dataset.campo] === s.value; });
      if (ok) { n[''] = (n[''] || 0) + 1; n[d.tipo] = (n[d.tipo] || 0) + 1; }
      tr.__fuera = !ok || (tipo !== '' && d.tipo !== tipo);
    });
    $('[data-tipo]').each(function () {
      this.setAttribute('aria-pressed', this.dataset.tipo === tipo);
      $(this).find('[data-cuenta]').text(n[this.dataset.tipo] || 0);
    });
    if (tabla()) tabla().dispatchEvent(new CustomEvent('crm:filtrar'));
  }

  $campos.on('change', function (e) { e.stopPropagation(); filtrar(); });   // sin volver a pedir el listado
  $('[data-tipo]').on('click', function () { tipo = this.dataset.tipo; filtrar(); });
  $('#btn-limpiar').on('click', function () {
    tipo = '';
    $campos.each(function () { this.value = ''; this.dispatchEvent(new Event('change')); });
  });

  return { listo: function () { opciones(); CRM.tablas(); filtrar(); } };   // lo llama visitas/list al llegar
})();
function buscar() {
  $('[data-cuenta]').text('–');
  CRM.listado('#div-visitas', '{{ route("visitas.list") }}', {
    fecha_desde: $('#inp-desde').val(), fecha_hasta: $('#inp-hasta').val(), comercial: $('#sel-comercial').val()
  }, 'No se han podido cargar las visitas. Inténtalo de nuevo.');
}
CRM.autoFiltros('filtros-visitas', buscar);
$(function () { buscar(); });
</script>
@endpush
