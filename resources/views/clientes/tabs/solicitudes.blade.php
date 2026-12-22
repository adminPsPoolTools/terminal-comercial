@php
  $fecha = fn ($f) => ($t = strtotime((string) $f)) ? date('d/m/Y', $t) : ($f ?: '—');
  $filas = collect($solicitudes ?? [])->filter(fn ($r) => ! is_null($r->CODIGO ?? null))->values();
  $realizadas = $filas->filter(fn ($r) => $r->PRESUPUESTO)->count();
@endphp
<div id="ct-solicitudes">
  <div class="flex flex-wrap items-end justify-between gap-3 px-4 pt-3">
    @if($filas->isNotEmpty())
    <div class="w-full sm:w-auto">
      <label for="sol-estado" class="form-label">Estado</label>
      <select id="sol-estado" class="form-select sm:w-48">
        <option value="pendiente" selected>Pendientes ({{ $filas->count() - $realizadas }})</option>
        <option value="realizado">Realizadas ({{ $realizadas }})</option>
        <option value="">Todas ({{ $filas->count() }})</option>
      </select>
    </div>
    @endif
    <a href="{{ route('solicitudes.crear', ['cliente' => $codigo ?? '']) }}" class="btn btn-primary min-h-[40px] w-full justify-center sm:w-auto">@include('partials.icon',['name'=>'plus']) Nueva solicitud</a>
  </div>
  @if($filas->isEmpty())
    <x-vacio>Sin solicitudes de presupuesto.</x-vacio>
  @else
  {{-- Buscador, orden y páginas: public/js/tablas.js --}}
  <div>
    <div class="table-wrapper">
      <table class="crm-table" data-paginar="10" data-filtrable>
        <thead><tr><th>Código</th><th>Fecha</th><th>Hora</th><th>Carácter</th><th>Categoría</th><th>Presupuesto</th></tr></thead>
        <tbody>
          @foreach($filas as $row)
          <tr data-estado="{{ $row->PRESUPUESTO ? 'realizado' : 'pendiente' }}">
            <td><a href="{{ route('solicitudes.detalle', ['codigo' => $row->CODIGO, 'desde' => 'cliente']) }}" class="inline-block py-2 font-mono text-xs font-semibold text-marca-700 hover:underline">{{ $row->CODIGO }}</a></td>
            <td class="whitespace-nowrap text-xs">{{ $fecha($row->FECHA ?? null) }}</td>
            <td class="text-xs">{{ substr(trim((string) ($row->HORA ?? '')), 0, 5) ?: '—' }}</td>
            <td class="text-xs">{{ $row->DESC_CARACTER ?? '—' }}</td>
            <td class="text-xs">{{ $row->DESCRIPCIONCATEGORIA ?? '—' }}</td>
            <td class="text-xs" data-orden="{{ $row->PRESUPUESTO }}">
              @if($row->PRESUPUESTO)<a href="{{ route('presupuestos.detalle', $row->PRESUPUESTO) }}" class="inline-block py-2 font-mono font-semibold text-marca-700 hover:underline" title="Ver presupuesto {{ $row->PRESUPUESTO }}">{{ $row->PRESUPUESTO }}</a>@else<x-estado texto="Pendiente" />@endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  <script>
  (function () {
    var sel = document.getElementById('sol-estado'), tabla = document.querySelector('#ct-solicitudes table');
    function filtrar() {
      Array.prototype.forEach.call(tabla.tBodies[0].rows, function (tr) { tr.__fuera = !!sel.value && tr.dataset.estado !== sel.value; });
      tabla.dispatchEvent(new CustomEvent('crm:filtrar'));
    }
    sel.addEventListener('change', filtrar);
    CRM.tablas(); filtrar();
  })();
  </script>
  @endif
</div>
