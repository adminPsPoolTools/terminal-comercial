{{--
  Logo corporativo PS Pool Equipment (sacado de www.ps-pool.com).
  <x-logo />                      → color, para fondos claros
  <x-logo variante="blanco" />    → letras blancas, para fondos oscuros (menú, login)
  <x-logo variante="isotipo" />   → solo la esfera (cuadrado), para espacios pequeños
  El alto se controla con clases: <x-logo class="h-10" />. Por defecto h-8.
--}}
@props(['variante' => 'color'])
@php
  $ficheros = [
    'color'   => ['logo-pspool-color.png', 480, 128],
    'blanco'  => ['logo-pspool-blanco.png', 480, 128],
    'isotipo' => ['isotipo.png', 96, 96],
  ];
  [$fichero, $ancho, $alto] = $ficheros[$variante] ?? $ficheros['color'];
@endphp
<img src="{{ asset('img/marca/' . $fichero) }}" alt="PS Pool Equipment" width="{{ $ancho }}" height="{{ $alto }}"
     decoding="async" {{ $attributes->merge(['class' => 'h-8 w-auto']) }}>
