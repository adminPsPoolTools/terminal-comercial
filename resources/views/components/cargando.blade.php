{{-- Estado de carga de un listado AJAX. En JS: CRM.cargando() devuelve el mismo HTML. --}}
@props(['texto' => 'Cargando...'])
<div {{ $attributes->merge(['class' => 'flex items-center justify-center gap-3 py-16 text-slate-400 text-sm']) }}><span class="spinner"></span> {{ $texto }}</div>
