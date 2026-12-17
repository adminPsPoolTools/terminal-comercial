{{--
  Misma estructura que el «Listado objetivos» del terminal antiguo: Mensual, Resto y Total incentivos.
  En móvil y tablet (< 1024 px) Mensual y Resto van en dos pestañas para no hacer tanto scroll.
--}}
@extends('layouts.app')
@section('title','Objetivos') @section('page-title','Objetivos Comerciales')
@php
  $num   = fn ($v, $d = 2) => number_format((float) $v, $d, ',', '.');
  $eur   = fn ($v) => $num($v) . ' €';
  $cant  = fn ($v) => (float) $v == 0.0 ? '0' : $num($v);
  $meses = [1=>'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  $mes   = fn ($m) => $meses[(int) $m] ?? ($m ?: '—');
  $signo = fn ($v) => $v > 0 ? 'text-green-700' : ($v < 0 ? 'text-red-600' : 'text-slate-600');
  $inc   = fn ($v) => $v > 0 ? 'font-semibold text-green-700' : 'text-slate-500';
  $varios = count(array_unique(array_merge(array_column($datos->bloques, 'comercial'), array_column($datos->resto, 'comercial')))) > 1;
  $hay    = $datos->bloques || $datos->resto;
@endphp
@section('content')
<div class="space-y-4">

  {{-- Periodo y totales --}}
  <div class="crm-card flex flex-col gap-4 p-4 lg:flex-row lg:items-end lg:justify-between">
    <form id="form-objetivos" method="GET" action="{{ route('objetivos.index') }}" class="grid grid-cols-2 gap-3 sm:flex sm:items-end">
      <div class="min-w-0"><label class="form-label" for="fecha_desde">Fecha desde</label><input id="fecha_desde" name="fecha_desde" type="date" class="form-input" value="{{ $desde }}" required></div>
      <div class="min-w-0"><label class="form-label" for="fecha_hasta">Fecha hasta</label><input id="fecha_hasta" name="fecha_hasta" type="date" class="form-input" value="{{ $hasta }}" required></div>
      <button class="btn btn-secondary col-span-2 min-h-[40px] justify-center">@include('partials.icon', ['name' => 'refresh']) Refrescar</button>
    </form>
    @if($hay)
    <dl class="grid grid-cols-2 gap-2 sm:grid-cols-3">
      <div class="col-span-2 rounded-lg bg-marca-700 px-4 py-2 text-white sm:order-last sm:col-span-1">
        <dt class="text-xs">Total incentivos</dt><dd class="whitespace-nowrap font-mono text-lg font-bold">{{ $eur($datos->total) }}</dd>
      </div>
      <div class="rounded-lg bg-slate-50 px-4 py-2"><dt class="text-xs text-slate-500">Mensual</dt><dd class="whitespace-nowrap font-mono font-semibold text-slate-900">{{ $eur($datos->totalMensual) }}</dd></div>
      <div class="rounded-lg bg-slate-50 px-4 py-2"><dt class="text-xs text-slate-500">Resto</dt><dd class="whitespace-nowrap font-mono font-semibold text-slate-900">{{ $eur($datos->totalResto) }}</dd></div>
    </dl>
    @endif
  </div>

  @if($error)
    <div class="crm-card"><div class="empty-state">No se pudieron cargar los objetivos. Inténtalo de nuevo.</div></div>
  @elseif(! $hay)
    <div class="crm-card"><div class="empty-state">Sin objetivos definidos para estas fechas.</div></div>
  @else

  @if($datos->bloques && $datos->resto)
  <div class="grid grid-cols-2 gap-1 rounded-lg bg-slate-200 p-1 lg:hidden" role="group" aria-label="Apartado">
    @foreach(['mensual' => 'Mensual', 'resto' => 'Resto'] as $v => $t)
    <button type="button" data-ver="{{ $v }}" aria-pressed="{{ $v === 'mensual' ? 'true' : 'false' }}" class="min-h-[40px] rounded-md text-sm font-semibold text-slate-600 aria-pressed:bg-white aria-pressed:text-marca-700 aria-pressed:shadow-sm">{{ $t }}</button>
    @endforeach
  </div>
  @endif

  {{-- Mensual --}}
  @if($datos->bloques)
  <section data-seccion="mensual">
    <h2 class="mb-2 hidden font-head font-semibold text-slate-900 lg:block">Mensual</h2>
    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-3">
      @foreach($datos->bloques as $b)
      <div class="crm-card {{ $b->conAnterior ? 'xl:col-span-2' : '' }}">
        <div class="px-4 py-3">
          <h3 class="break-words text-sm font-semibold text-slate-900">{{ $b->titulo ?: 'Objetivo mensual' }}</h3>
          @if($varios)<p class="text-xs text-slate-500">{{ $b->comercial }}</p>@endif
        </div>

        @if($b->conAnterior)
        {{-- Móvil: dos líneas por mes --}}
        <ul class="divide-y divide-slate-100 border-t border-slate-100 md:hidden">
          @foreach($b->meses as $m)
          <li class="px-4 py-2.5">
            <div class="flex items-baseline justify-between gap-3 text-sm"><span class="font-medium text-slate-900">{{ $mes($m->mes) }}</span><span class="font-mono font-semibold text-slate-900">{{ $num($m->obtenido) }}</span></div>
            <div class="flex items-baseline justify-between gap-3 text-xs text-slate-500"><span>Año ant. <span class="font-mono">{{ $num($m->anterior) }}</span></span><span class="font-mono font-semibold {{ $signo($m->variacion) }}">{{ $num($m->variacion) }} %</span></div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-3 text-xs text-slate-500">
              <span>Falta <span class="font-mono">{{ $cant($m->falta) }}</span></span>
              <span>Incentivo <span class="font-mono {{ $inc($m->incentivo) }}">{{ $eur($m->incentivo) }}</span>@if($m->extra) <span class="font-mono {{ $inc($m->extra) }}">+ {{ $eur($m->extra) }}</span>@endif</span>
            </div>
          </li>
          @endforeach
          <li class="space-y-0.5 bg-slate-50 px-4 py-2.5 text-sm">
            <div class="flex justify-between gap-3"><span>Total incentivo</span><strong class="font-mono">{{ $eur($b->incentivo) }}</strong></div>
            <div class="flex justify-between gap-3"><span>Total incentivo año anterior</span><strong class="font-mono">{{ $eur($b->extra) }}</strong></div>
          </li>
        </ul>
        @endif

        <div class="{{ $b->conAnterior ? 'hidden md:block' : '' }} table-wrapper" data-tabla="no" data-tabla-movil="no">
          <table class="crm-table tabla-densa">
            <thead>
              @if($b->conAnterior)<tr><th colspan="3"></th><th colspan="4" class="border-l border-slate-200 !text-center">Año anterior</th></tr>@endif
              <tr>
                <th>Mes</th><th class="td-right">Obtenido</th>
                @if($b->conAnterior)
                  <th class="td-right">Incentivo</th>
                  <th class="td-right border-l border-slate-200">Obtenido</th><th class="td-right">Porcentaje</th><th class="td-right">Falta</th><th class="td-right">Incentivo</th>
                @else
                  <th class="td-right">Falta</th><th class="td-right">Incentivo</th>
                @endif
              </tr>
            </thead>
            <tbody>
              @foreach($b->meses as $m)
              <tr>
                <td class="text-sm">{{ $mes($m->mes) }}</td>
                <td class="td-right font-mono text-sm">{{ $num($m->obtenido) }}</td>
                @if($b->conAnterior)
                  <td class="td-right font-mono text-sm"><span class="{{ $inc($m->incentivo) }}">{{ $eur($m->incentivo) }}</span></td>
                  <td class="td-right border-l border-slate-200 font-mono text-sm">{{ $eur($m->anterior) }}</td>
                  <td class="td-right font-mono text-sm"><span class="{{ $signo($m->variacion) }}">{{ $num($m->variacion) }} %</span></td>
                  <td class="td-right font-mono text-sm">{{ $cant($m->falta) }}</td>
                  <td class="td-right font-mono text-sm"><span class="{{ $inc($m->extra) }}">{{ $eur($m->extra) }}</span></td>
                @else
                  <td class="td-right font-mono text-sm">{{ $cant($m->falta) }}</td>
                  <td class="td-right font-mono text-sm"><span class="{{ $inc($m->incentivo) }}">{{ $eur($m->incentivo) }}</span></td>
                @endif
              </tr>
              @endforeach
            </tbody>
            <tfoot><tr class="total-row">
              @if($b->conAnterior)
                <td colspan="2" class="text-sm font-semibold">Total</td><td class="td-right font-mono text-sm font-bold">{{ $eur($b->incentivo) }}</td>
                <td colspan="3" class="border-l border-slate-200"></td><td class="td-right font-mono text-sm font-bold">{{ $eur($b->extra) }}</td>
              @else
                <td colspan="3" class="text-sm font-semibold">Total</td><td class="td-right font-mono text-sm font-bold">{{ $eur($b->incentivo) }}</td>
              @endif
            </tr></tfoot>
          </table>
        </div>
      </div>
      @endforeach
    </div>
  </section>
  @endif

  {{-- Resto --}}
  @if($datos->resto)
  <section data-seccion="resto" class="{{ $datos->bloques ? 'hidden lg:block' : '' }}">
    <h2 class="mb-2 hidden font-head font-semibold text-slate-900 lg:block">Resto</h2>
    <div class="crm-card">
      <ul class="divide-y divide-slate-100 md:hidden">
        @foreach($datos->resto as $o)
        <li class="px-4 py-3">
          <div class="flex items-start justify-between gap-3 text-sm"><span class="min-w-0 break-words font-medium text-slate-900">{{ $o->titulo }}</span><span class="shrink-0 whitespace-nowrap font-mono {{ $inc($o->incentivo) }}">{{ $eur($o->incentivo) }}</span></div>
          @if($varios)<p class="text-xs text-slate-500">{{ $o->comercial }}</p>@endif
          <x-progreso :pct="$o->pct" class="mt-1.5" />
          <div class="mt-1 flex flex-wrap justify-between gap-x-3 text-xs text-slate-500"><span>Obtenido <strong class="font-mono text-slate-700">{{ $num($o->obtenido) }}</strong></span><span>Falta <strong class="font-mono text-slate-700">{{ $cant($o->falta) }}</strong></span></div>
        </li>
        @endforeach
        <li data-fija class="flex justify-between gap-3 bg-slate-50 px-4 py-3 text-sm"><span>Total</span><strong class="font-mono">{{ $eur($datos->totalResto) }}</strong></li>
      </ul>

      <div class="hidden md:block table-wrapper">
        <table class="crm-table tabla-densa">
          <thead><tr>@if($varios)<th>Vendedor</th>@endif<th>Objetivo</th><th>Progreso</th><th class="td-right">Obtenido</th><th class="td-right">Falta</th><th class="td-right">Incentivo</th></tr></thead>
          <tbody>
            @foreach($datos->resto as $o)
            <tr>
              @if($varios)<td class="text-sm">{{ $o->comercial ?: '—' }}</td>@endif
              <td class="!whitespace-normal min-w-[14rem] text-sm">{{ $o->titulo }}</td>
              <td class="min-w-[9rem]" data-orden="{{ $o->pct === null ? '' : round($o->pct) }}"><x-progreso :pct="$o->pct" /></td>
              <td class="td-right font-mono text-sm">{{ $num($o->obtenido) }}</td>
              <td class="td-right font-mono text-sm">{{ $cant($o->falta) }}</td>
              <td class="td-right font-mono text-sm"><span class="{{ $inc($o->incentivo) }}">{{ $eur($o->incentivo) }}</span></td>
            </tr>
            @endforeach
          </tbody>
          <tfoot><tr class="total-row"><td colspan="{{ $varios ? 5 : 4 }}" class="text-sm font-semibold">Total</td><td class="td-right font-mono text-sm font-bold">{{ $eur($datos->totalResto) }}</td></tr></tfoot>
        </table>
      </div>
    </div>
  </section>
  @endif

  @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
  var espera, $form = $('#form-objetivos');
  $form.on('change', 'input', function () {      // se actualiza solo con las dos fechas completas
    clearTimeout(espera);
    espera = setTimeout(function () {
      if ($('#fecha_desde').val() >= '1990' && $('#fecha_hasta').val() >= '1990') $form.trigger('submit');
    }, 800);
  }).on('submit', function () { clearTimeout(espera); $form.find('button').prop('disabled', true).text('Cargando…'); });
  $(window).on('pageshow', function (e) { if (e.originalEvent.persisted) $form.find('button').prop('disabled', false).text('Refrescar'); });

  $('[data-ver]').on('click', function () {      // pestañas de móvil y tablet
    var ver = this.getAttribute('data-ver');
    $('[data-ver]').each(function () { this.setAttribute('aria-pressed', this.getAttribute('data-ver') === ver); });
    $('[data-seccion]').each(function () { $(this).toggleClass('hidden lg:block', this.getAttribute('data-seccion') !== ver); });
  });
})();
</script>
@endpush
