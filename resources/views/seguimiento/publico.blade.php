<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#042c5a">
  <title>Seguimiento del envío {{ $albaran }} · PS Pool</title>
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/marca/favicon-32.png') }}">
  <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">
</head>
<body class="min-h-screen bg-slate-100 font-body text-slate-800">
@php
  $estado = $datos['estado'] ?? null;
  $insignia = ['entregado' => 'bg-green-100 text-green-800', 'green' => 'bg-green-100 text-green-800',
               'reparto' => 'bg-amber-100 text-amber-800', 'yellow' => 'bg-amber-100 text-amber-800',
               'incidencia' => 'bg-red-100 text-red-800', 'red' => 'bg-red-100 text-red-800'][$estado['tipo'] ?? ''] ?? 'bg-marca-100 text-marca-900';
@endphp
<main class="mx-auto max-w-4xl px-4 py-4 sm:py-8 space-y-4">

  <header class="rounded-2xl bg-gradient-to-br from-marca-900 to-marca-700 p-5 sm:p-6 text-white flex flex-wrap items-center justify-between gap-4">
    <div class="min-w-0">
      <h1 class="font-head text-2xl font-bold">Seguimiento del envío</h1>
      <p class="text-sm text-marca-100">Albarán <strong class="text-white">{{ $albaran }}</strong></p>
      @if(! $error && $estado)
        <span class="mt-3 inline-block rounded-full px-4 py-1.5 text-sm font-bold {{ $insignia }}">{{ $estado['texto'] }}</span>
        <p class="mt-2 text-sm text-marca-100">Última actualización: <strong class="text-white">{{ $estado['fecha'] }}</strong></p>
      @endif
    </div>
    <div class="rounded-xl bg-white px-3 py-2"><x-logo variante="color" class="h-9" /></div>
  </header>

  @if($error)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900">{{ $error }}</div>
  @else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <section class="rounded-xl bg-white p-4 sm:p-5 shadow-sm min-w-0">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Envío</h2>
        <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2 text-sm">
          @foreach(['Nº expedición' => $datos['expedicion'], 'Fecha de envío' => $datos['envio']['fecha_envio'] ?? '', 'Peso' => $datos['envio']['peso'] ?? '', 'Referencia' => $datos['envio']['referencia'] ?? '', 'SSCC' => $datos['envio']['sscc'] ?? ''] as $l => $v)
            @if((string) $v !== '')
              <dt class="text-slate-500">{{ $l }}</dt><dd class="font-semibold break-words min-w-0">{{ $v }}</dd>
            @endif
          @endforeach
        </dl>
      </section>

      <section class="rounded-xl bg-white p-4 sm:p-5 shadow-sm min-w-0 space-y-3 text-sm">
        <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500">Direcciones</h2>
        @foreach(['Remitente' => $datos['envio']['remitente'] ?? [], 'Destinatario' => $datos['envio']['destinatario'] ?? []] as $t => $d)
          <div class="min-w-0">
            <p class="text-xs font-bold uppercase text-slate-400">{{ $t }}</p>
            <p class="font-semibold break-words">{{ $d['nombre'] ?? '' }}</p>
            @if(!empty($d['calle']))<p class="break-words">{{ $d['calle'] }}</p>@endif
            <p>{{ $d['poblacion'] ?? '' }}</p>
          </div>
        @endforeach
      </section>
    </div>

    <section class="rounded-xl bg-white p-4 sm:p-5 shadow-sm">
      <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Historial</h2>
      @if(count($datos['historial']))
        <ol class="relative ml-2 border-l-2 border-slate-200">
          @foreach($datos['historial'] as $e)
            <li class="relative pl-5 pb-5 last:pb-0">
              <span class="absolute -left-[9px] top-1 h-4 w-4 rounded-full border-2 border-white {{ $e['codigo'] === 'Z' ? 'bg-green-500' : ($e['codigo'] === 'B' ? 'bg-red-500' : ($loop->first ? 'bg-marca-500' : 'bg-slate-300')) }}"></span>
              <p class="font-semibold">{{ $e['texto'] }}</p>
              <p class="text-xs text-slate-500">{{ $e['fecha'] }}</p>
              @if($e['notas'])<p class="mt-1 text-sm text-slate-600 break-words">{{ $e['notas'] }}</p>@endif
            </li>
          @endforeach
        </ol>
      @else
        <p class="text-sm text-slate-500">Sin estados disponibles todavía.</p>
      @endif
    </section>
  @endif

  <p class="text-center text-xs text-slate-400">Información de seguimiento proporcionada por Dachser · PS POOL EQUIPMENT SL<br>Este enlace es personal y caduca a los {{ (int) config('crm.api_externa.dias_enlace', 30) }} días.</p>
</main>
</body>
</html>
