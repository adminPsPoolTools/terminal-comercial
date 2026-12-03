{{--
  Resultados de la búsqueda de artículos. Precio y foto se piden por fila al verse en pantalla
  (articulos.resumen) y la disponibilidad al escribir una cantidad (articulos.disponibilidad):
  el JS está en articulos/index.blade.php (Articulos.iniciar()).
--}}
@php
  $filas = collect($articulos ?? [])->filter(fn ($r) => ! is_null($r->CODIGO ?? null))
    ->map(fn ($r) => (object) ['codigo' => trim((string) $r->CODIGO), 'descripcion' => $r->DESCRIPCION ?? '—']);
  $foto = '<span data-foto class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 text-slate-300">'
        . '<svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.16-5.16a2.25 2.25 0 0 1 3.18 0l5.16 5.16m-1.5-1.5 1.41-1.41a2.25 2.25 0 0 1 3.18 0l2.91 2.91M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg></span>';
@endphp
@if($filas->isEmpty())
  <x-vacio>Sin artículos para la búsqueda indicada.</x-vacio>
@else
<div class="px-4 pt-3 text-xs text-slate-500">{{ $filas->count() }}{{ $hayMas ? '+' : '' }} artículos · página {{ $pagina }}</div>

{{-- Móvil y tablet: tarjetas (la tabla tiene 6 columnas y no cabe a 820 px) --}}
<ul class="lg:hidden divide-y divide-slate-100 md:grid md:grid-cols-2 md:divide-y-0 md:gap-px md:bg-slate-100">
  @foreach($filas as $a)
    <li class="bg-white px-4 py-3" data-articulo="{{ $a->codigo }}">
      <div class="flex items-start gap-3">
        {!! $foto !!}
        <div class="min-w-0 flex-1">
          <p class="font-medium text-slate-900 break-words">{{ $a->descripcion }}</p>
          <div class="mt-0.5 flex flex-wrap items-baseline justify-between gap-x-3">
            <span class="font-mono text-xs font-semibold text-marca-700">{{ $a->codigo }}</span>
            <span data-precio class="font-mono text-sm font-semibold text-slate-900"><span class="text-slate-300">—</span></span>
          </div>
        </div>
      </div>
      <div class="mt-2 flex items-center gap-2">
        <label class="sr-only" for="m-cant-{{ $loop->index }}">Cantidad de {{ $a->codigo }}</label>
        <input id="m-cant-{{ $loop->index }}" data-cantidad type="number" inputmode="decimal" min="1" step="any" placeholder="Cant."
               class="form-input w-24 shrink-0 text-center">
        <div data-disp class="min-w-0 flex-1 text-xs text-slate-400">Escribe una cantidad para ver la disponibilidad</div>
      </div>
    </li>
  @endforeach
</ul>

{{-- Escritorio: tabla --}}
<div class="hidden lg:block table-wrapper rounded-xl">
  <table class="crm-table">
    <thead><tr><th class="w-16"><span class="sr-only">Foto</span></th><th>Código</th><th>Descripción</th><th class="td-right">PVP</th><th class="w-28">Cantidad</th><th>Disponibilidad</th></tr></thead>
    <tbody>
      @foreach($filas as $a)
        <tr data-articulo="{{ $a->codigo }}">
          <td class="py-2">{!! $foto !!}</td>
          <td class="font-mono text-xs font-semibold text-marca-700 whitespace-nowrap">{{ $a->codigo }}</td>
          <td class="font-medium !whitespace-normal"><span class="block min-w-[12rem] max-w-[26rem] break-words">{{ $a->descripcion }}</span></td>
          <td class="td-right whitespace-nowrap"><span data-precio class="font-mono text-sm font-semibold text-slate-900"><span class="text-slate-300">—</span></span></td>
          <td>
            <label class="sr-only" for="t-cant-{{ $loop->index }}">Cantidad de {{ $a->codigo }}</label>
            <input id="t-cant-{{ $loop->index }}" data-cantidad type="number" inputmode="decimal" min="1" step="any" placeholder="Cant."
                   class="form-input w-24 text-center">
          </td>
          <td class="!whitespace-normal"><div data-disp class="min-w-[11rem] max-w-[18rem] text-xs text-slate-400">—</div></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>

@if($pagina > 1 || $hayMas)
<div class="flex items-center justify-between gap-3 p-3 border-t border-slate-100 text-sm">
  <button type="button" class="btn btn-secondary btn-sm min-h-[40px]" onclick="buscar({{ $pagina - 1 }})" @disabled($pagina <= 1)>← Anterior</button>
  <span class="text-slate-500">Página {{ $pagina }}</span>
  <button type="button" class="btn btn-secondary btn-sm min-h-[40px]" onclick="buscar({{ $pagina + 1 }})" @disabled(! $hayMas)>Siguiente →</button>
</div>
@endif
@endif
