{{--
  Un campo del panel de filtros: ancho completo en móvil, ancho natural desde sm.
  <x-filtro label="Estado" for="sel-estado"><select id="sel-estado" class="form-select">…</select></x-filtro>
  ancho="flex" para el campo que debe ocupar el espacio sobrante (búsqueda por texto).
--}}
@props(['label', 'for' => null, 'ancho' => 'auto'])
<div {{ $attributes->merge(['class' => 'filter-group w-full ' . ($ancho === 'flex' ? 'sm:flex-1 sm:min-w-[10rem]' : 'sm:w-auto sm:min-w-[9rem] sm:max-w-[16rem]')]) }}>
  <label class="form-label" @if($for) for="{{ $for }}" @endif>{{ $label }}</label>
  {{ $slot }}
</div>
