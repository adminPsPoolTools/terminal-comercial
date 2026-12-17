@extends('layouts.app')
@section('title', 'Solicitudes de presupuesto')
@section('page-title', 'Solicitudes de presupuesto')

@section('content')
<div class="space-y-4">

  @if(session('success'))
    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('success') }}</div>
  @endif

  <a href="{{ route('solicitudes.crear') }}" class="btn btn-primary w-full justify-center min-h-[44px] lg:hidden">@include('partials.icon',['name'=>'plus']) Nueva solicitud</a>

  {{-- Situación: por defecto, las que aún no tienen presupuesto --}}
  <div class="grid grid-cols-3 gap-2 sm:gap-3" role="group" aria-label="Situación de las solicitudes">
    @foreach(['pendientes' => 'Pendientes', 'hechas' => 'Hechas', 'todas' => 'Todas'] as $clave => $texto)
      <button type="button" data-situacion="{{ $clave }}" aria-pressed="{{ $clave === 'pendientes' ? 'true' : 'false' }}"
              class="min-w-0 rounded-xl border border-slate-200 bg-white p-3 text-left shadow-sm transition-colors hover:border-marca-500 aria-pressed:border-marca-700 aria-pressed:bg-marca-50 sm:p-4">
        <span class="block truncate text-[11px] font-semibold text-slate-500 sm:text-xs">{{ $texto }}</span>
        <span data-cuenta class="block font-head text-2xl font-bold text-marca-900">–</span>
        <span data-detalle class="block min-h-[1rem] text-[11px] leading-4 text-slate-500 sm:text-xs"></span>
      </button>
    @endforeach
  </div>

  <x-filtros id="filtros-solicitudes">
    <x-filtro label="Fecha desde" for="inp-desde"><input id="inp-desde" type="date" class="form-input" value="{{ date('Y') }}-01-01"></x-filtro>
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
    @foreach(['cliente' => ['Cliente', 'Todos'], 'caracter' => ['Carácter', 'Todos'], 'categoria' => ['Categoría', 'Todas'], 'estado' => ['Estado del presupuesto', 'Todos']] as $campo => [$texto, $todos])
      <x-filtro :label="$texto" for="sel-{{ $campo }}">
        <select id="sel-{{ $campo }}" data-campo="{{ $campo }}" class="form-select" data-buscable><option value="">{{ $todos }}</option></select>
      </x-filtro>
    @endforeach
    <button id="btn-limpiar" type="button" class="btn btn-secondary w-full sm:w-auto min-h-[40px] justify-center">Limpiar filtros</button>
    <button id="btn-buscar" type="button" data-filtros-buscar onclick="buscar()" class="btn btn-primary w-full sm:w-auto min-h-[40px] justify-center">@include('partials.icon',['name'=>'refresh']) Refrescar</button>
    <a href="{{ route('solicitudes.crear') }}" class="hidden lg:inline-flex btn btn-secondary min-h-[40px]">@include('partials.icon',['name'=>'plus']) Nueva solicitud</a>
  </x-filtros>

  <div id="div-solicitudes" class="crm-card"><x-cargando /></div>
</div>
@endsection

@push('scripts')
<script>
var Solicitudes = (function () {
  var situacion = 'pendientes', $campos = $('#filtros-solicitudes [data-campo]');
  function tabla() { return document.querySelector('#div-solicitudes table'); }
  function filas() { var t = tabla(); return t ? Array.prototype.slice.call(t.tBodies[0].rows) : []; }
  function euros(n) { return n.toLocaleString('es-ES', { maximumFractionDigits: 0 }) + ' €'; }

  // Opciones de cada desplegable = valores del listado. Se conserva lo elegido si sigue existiendo.
  function opciones() {
    $campos.each(function () {
      var campo = this.dataset.campo, antes = this.value, valores = {};
      filas().forEach(function (tr) { if (tr.dataset[campo]) valores[tr.dataset[campo]] = 1; });
      var sel = this, todos = this.options[0];
      this.textContent = ''; this.appendChild(todos);
      Object.keys(valores).sort(function (a, b) { return a.localeCompare(b, 'es'); }).forEach(function (v) {
        sel.appendChild(new Option(v, v, false, v === antes));
      });
    });
  }
  function filtrar() {
    var n = { pendientes: 0, hechas: 0, todas: 0 }, importe = 0, mas = 0;
    filas().forEach(function (tr) {
      var d = tr.dataset, ok = $campos.toArray().every(function (s) { return !s.value || d[s.dataset.campo] === s.value; });
      if (ok) {
        n.todas++; n[d.situacion]++;
        if (d.situacion === 'hechas') importe += +d.importe || 0; else mas = Math.max(mas, +d.dias || 0);
      }
      tr.__fuera = !ok || (situacion !== 'todas' && d.situacion !== situacion);
    });
    var detalle = { pendientes: n.pendientes && mas ? 'Más antigua: ' + mas + (mas === 1 ? ' día' : ' días') : '', hechas: n.hechas ? euros(importe) : '', todas: '' };
    $('[data-situacion]').each(function () {
      var s = this.dataset.situacion;
      this.setAttribute('aria-pressed', s === situacion);
      $(this).find('[data-cuenta]').text(n[s]);
      $(this).find('[data-detalle]').text(detalle[s]);
    });
    if (tabla()) tabla().dispatchEvent(new CustomEvent('crm:filtrar'));
  }

  $campos.on('change', function (e) {
    e.stopPropagation();                       // no hace falta volver a pedir el listado
    if (this.dataset.campo === 'estado' && this.value && situacion === 'pendientes') situacion = 'hechas';
    filtrar();
  });
  $('[data-situacion]').on('click', function () {
    situacion = this.dataset.situacion;
    if (situacion === 'pendientes') $('#sel-estado').val('')[0].dispatchEvent(new Event('change'));   // las pendientes no tienen estado
    filtrar();
  });
  $('#btn-limpiar').on('click', function () {
    situacion = 'pendientes';
    $campos.each(function () { this.value = ''; this.dispatchEvent(new Event('change')); });
  });

  return { listo: function () { opciones(); CRM.tablas(); filtrar(); } };   // lo llama solicitudes/list al llegar
})();
function buscar() {
  $('[data-cuenta]').text('–'); $('[data-detalle]').text('');
  CRM.listado('#div-solicitudes', '{{ route("solicitudes.list") }}', {
    fecha_desde: $('#inp-desde').val(), fecha_hasta: $('#inp-hasta').val(), comercial: $('#sel-comercial').val()
  }, 'No se han podido cargar las solicitudes. Inténtalo de nuevo.');
}
CRM.autoFiltros('filtros-solicitudes', buscar);
$(function () { buscar(); });
</script>
@endpush
