{{--
  Barra de progreso con su porcentaje: verde ≥ 100 %, ámbar ≥ 75 %, rojo por debajo.
  <x-progreso :pct="82.5" />   pct null → «—» · :suave="true" → gris (p. ej. meses que aún no han llegado)
--}}
@props(['pct' => null, 'suave' => false])
@php
  [$barra, $texto] = match (true) {
    $pct === null || $suave => ['bg-slate-300', 'text-slate-500'],
    $pct >= 100             => ['bg-green-500', 'text-green-700'],
    $pct >= 75              => ['bg-amber-500', 'text-amber-700'],
    default                 => ['bg-red-500', 'text-red-600'],
  };
@endphp
<span {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
  <span class="h-2 min-w-0 flex-1 overflow-hidden rounded-full bg-slate-200"><span class="block h-2 rounded-full {{ $barra }}" style="width:{{ max(0, min(100, (float) $pct)) }}%"></span></span>
  <span class="shrink-0 whitespace-nowrap font-mono text-xs font-bold {{ $texto }}">{{ $pct === null ? '—' : number_format($pct, 1, ',', '.') . ' %' }}</span>
</span>
