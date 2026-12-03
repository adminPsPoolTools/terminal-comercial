{{--
  Panel de filtros responsive. En móvil y tablet (< 1024 px) queda plegado tras un botón «Filtros»; desde lg se
  ve siempre en línea. Los botones con el atributo data-filtros-buscar pliegan el panel en
  móvil/tablet al pulsarlos, para que se vean los resultados (JS global en layouts/app.blade.php).

  <x-filtros id="filtros-expedientes">
    <x-filtro label="Fecha desde"><input id="inp-fecha" type="date" class="form-input"></x-filtro>
    ...
    <button class="btn btn-primary" data-filtros-buscar onclick="buscar()">Refrescar</button>
  </x-filtros>

  :plegable="false" para paneles de 1–3 filtros, que no necesitan plegarse.
--}}
@props(['id' => 'filtros', 'plegable' => true])
<div class="crm-card p-4">
  @if($plegable)
    <button type="button" data-toggle-filtros="{{ $id }}" aria-expanded="false" aria-controls="{{ $id }}"
            class="lg:hidden flex w-full min-h-[40px] items-center justify-between gap-2 text-sm font-semibold text-slate-700">
      <span class="flex items-center gap-2">
        <svg class="w-4 h-4 text-marca-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8.5V19l-4 2v-8.5L3 4z"/></svg>
        Filtros
      </span>
      <svg class="w-4 h-4 text-slate-400 transition-transform" data-chevron fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
    </button>
  @endif
  <div id="{{ $id }}" data-filtros
       {{ $attributes->merge(['class' => ($plegable ? 'hidden lg:flex mt-3 lg:mt-0' : 'flex') . ' flex-wrap gap-3 items-end']) }}>
    {{ $slot }}
  </div>
</div>
