{{--
  Cabecera de una ficha de detalle: título (que puede ser largo), subtítulo y botón Volver.
  <x-cabecera-ficha titulo="Expediente 1087" :subtitulo="$exp->DESCRIPCION" :volver="route('expedientes.index')">
    (acciones opcionales: botones, insignias)
  </x-cabecera-ficha>
--}}
@props(['titulo', 'subtitulo' => null, 'volver' => null])
<div {{ $attributes->merge(['class' => 'flex items-start gap-4']) }}>
  <div class="flex-1 min-w-0">
    <h2 class="font-head font-bold text-xl text-slate-900 break-words">{{ $titulo }}</h2>
    @if($subtitulo)<p class="mt-0.5 text-sm text-slate-500 break-words">{{ $subtitulo }}</p>@endif
  </div>
  @if(trim($slot) !== '')<div class="flex flex-wrap gap-2 shrink-0">{{ $slot }}</div>@endif
  @if($volver)
    <a href="{{ $volver }}" class="btn btn-secondary shrink-0 min-h-[40px]">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      <span class="hidden sm:inline">Volver</span>
    </a>
  @endif
</div>
