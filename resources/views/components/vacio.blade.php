{{-- Listado sin resultados. <x-vacio>Sin expedientes para los filtros seleccionados.</x-vacio> --}}
<div {{ $attributes->merge(['class' => 'empty-state']) }}>{{ $slot }}</div>
