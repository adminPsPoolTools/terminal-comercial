@php
  // Las más recientes primero
  $filas = collect($incidencias ?? [])->filter(fn ($r) => ! is_null($r->CODIGO ?? null))
      ->sortByDesc(fn ($r) => [strtotime((string) ($r->FECHA ?? '')) ?: 0, (int) $r->CODIGO])->values();
  $fecha = fn ($f) => ($t = strtotime((string) $f)) ? date('d/m/Y', $t) : ($f ?: '—');
@endphp
@if($filas->isEmpty())
  <x-vacio>Sin incidencias para los filtros seleccionados.</x-vacio>
@else
{{-- Buscador, orden y páginas: initCrmTable (layouts/app.blade.php) --}}
<div id="ct-incidencias-sat" data-por-pagina="20">
  <div class="flex flex-wrap items-center gap-3 px-4 py-3 border-b border-slate-100">
    <div class="relative w-full sm:w-auto">
      <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="text" class="tab-search form-input !pl-9 w-full sm:w-72" placeholder="Buscar cliente, artículo, código…" aria-label="Buscar en incidencias">
    </div>
    <span class="tab-count text-xs text-slate-500"></span>
    <div class="ml-auto flex items-center gap-2 shrink-0">
      <button type="button" class="btn-tab-prev btn btn-sm btn-secondary" disabled>‹ Ant.</button>
      <span class="tab-page-info w-14 text-center text-xs font-medium text-slate-500"></span>
      <button type="button" class="btn-tab-next btn btn-sm btn-secondary">Sig. ›</button>
    </div>
  </div>
  <div class="table-wrapper">
    <table class="crm-table">
      <thead><tr>
        @foreach(['Código', 'Fecha', 'Cliente', 'Artículo', 'Estado'] as $t)<th class="srt">{{ $t }} <span class="sa text-slate-300">↕</span></th>@endforeach
      </tr></thead>
      <tbody>
        @foreach($filas as $row)
        <tr>
          <td class="font-mono text-xs font-semibold">{{ $row->CODIGO }}</td>
          <td class="text-xs whitespace-nowrap">{{ $fecha($row->FECHA ?? null) }}</td>
          <td class="text-sm !whitespace-normal min-w-[10rem]">@if(! empty($row->C_CODIGO))<a href="{{ route('clientes.detalle', $row->C_CODIGO) }}" class="text-marca-700 hover:underline">{{ $row->CLIENTE ?? $row->C_CODIGO }}</a>@else{{ $row->CLIENTE ?? '—' }}@endif</td>
          <td class="text-sm !whitespace-normal min-w-[12rem]">{{ $row->ARTICULO ?? '—' }}</td>
          <td><x-estado :texto="$row->ESTADO ?? null" /></td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
<script>
window.initCrmTable && window.initCrmTable('ct-incidencias-sat');
</script>
@endif
