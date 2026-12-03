{{--
  Insignia de estado con color deducido del texto (o forzado con color="green|yellow|red|blue|gray|orange").
  <x-estado :texto="$row->ESTADO" />
--}}
@props(['texto' => null, 'color' => null])
@php
  $t = mb_strtolower(trim((string) $texto));
  $color ??= match (true) {
    $t === ''                                                         => 'gray',
    str_contains($t, 'cerr') || str_contains($t, 'cancel') || str_contains($t, 'anul') || str_contains($t, 'rechaz') => 'gray',
    str_contains($t, 'abiert') || str_contains($t, 'realiz') || str_contains($t, 'acept') || str_contains($t, 'servid') || str_contains($t, 'pagad') => 'green',
    str_contains($t, 'urgent') || str_contains($t, 'vencid') || str_contains($t, 'error') => 'red',
    str_contains($t, 'pendient') || str_contains($t, 'aplaz') || str_contains($t, 'espera') => 'yellow',
    default                                                           => 'blue',
  };
@endphp
<span {{ $attributes->merge(['class' => 'badge badge-' . $color]) }}>{{ $texto !== null && trim((string) $texto) !== '' ? $texto : '—' }}</span>
