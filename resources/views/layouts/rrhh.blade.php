<!DOCTYPE html>
{{-- Layout de Recursos Humanos para empleados SIN sesión de comercial (sin el menú del CRM). --}}
<html lang="es" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Recursos Humanos') · Ps-pool</title>
  <meta name="theme-color" content="#042c5a">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/marca/favicon-32.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('img/marca/apple-touch-icon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">
</head>
<body class="min-h-full bg-slate-100 text-slate-900 font-body antialiased">
  <header class="sticky top-0 z-30 bg-sidebar text-white shadow">
    <div class="mx-auto flex h-14 max-w-4xl items-center gap-3 px-4">
      <x-logo variante="blanco" class="h-8 w-auto" />
      <span class="hidden sm:inline text-xs font-semibold uppercase tracking-[0.2em] text-marca-300">Recursos Humanos</span>
      @if(session()->has('rrhh_id'))
        <form method="POST" action="{{ route('rrhh.salir') }}" class="ml-auto">
          @csrf
          <button type="submit" class="min-h-[40px] rounded-lg px-3 text-sm font-semibold text-marca-100 hover:bg-white/10">Salir</button>
        </form>
      @endif
    </div>
  </header>
  <main id="content-area" class="mx-auto max-w-4xl">
    @yield('content')
  </main>
  <script src="{{ asset('js/jquery.min.js') }}"></script>
  <script>$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });</script>
  @stack('scripts')
</body>
</html>
