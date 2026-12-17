{{--
  PC: a la izquierda los objetivos con su progreso; a la derecha el resumen o el detalle del elegido.
  Móvil y tablet (< 1024 px): primero los objetivos con su barra; al tocar uno, su detalle con «‹ Objetivos».
  El elegido va en la URL (#slug): funciona el botón Atrás. Los datos ya están en la página, no se vuelve a pedir nada.
--}}
@extends('layouts.app')
@section('title','Objetivos') @section('page-title','Objetivos Comerciales')
@php
  $num   = fn ($v, $d = 2) => number_format((float) ($v ?? 0), $d, ',', '.');
  $meses = [1=>'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  $signo = fn ($v) => (float) ($v ?? 0) >= 0 ? 'text-green-700' : 'text-red-600';
  $pct   = fn ($r) => (float) ($r->OBJETIVO ?? 0) > 0 ? round((float) ($r->VENDIDOS ?? 0) / (float) $r->OBJETIVO * 100, 1) : null;
  $varios   = fn ($filas) => count(array_unique(array_map(fn ($r) => trim((string) ($r->NOMBRE ?? '')), $filas))) > 1;
  $mesHoy   = (int) date('n');
  $futuro   = fn ($m) => $m > 0 && ($anio > (int) date('Y') || ($anio === (int) date('Y') && $m > $mesHoy));
@endphp
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-[16rem_minmax(0,1fr)] gap-4 items-start">

  {{-- Año y objetivos --}}
  <div id="menu-objetivos" class="crm-card p-4 lg:p-3 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
      <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">Año
        <select id="sel-anio" class="form-select w-28">
          @for($a = (int) date('Y') + 1; $a >= (int) date('Y') - 5; $a--)
            <option value="{{ $a }}" @selected($a == $anio)>{{ $a }}</option>
          @endfor
        </select>
      </label>
      @if($importeExtra !== null)
        <p class="text-xs text-slate-500">Comisión extra total <strong class="block font-mono text-sm text-slate-900">{{ $num($importeExtra) }} €</strong></p>
      @endif
    </div>

    @if($objetivos)
    <nav aria-label="Objetivos" class="mt-3 border-t border-slate-100 pt-3">
      <a href="#" data-objetivo="" class="mb-1 hidden min-h-[36px] items-center rounded-lg px-2 text-sm font-medium text-slate-700 hover:bg-marca-50 aria-[current=true]:bg-marca-50 aria-[current=true]:font-semibold aria-[current=true]:text-marca-700 lg:flex">Resumen de todos</a>
      <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2 lg:gap-0.5">
        @foreach($objetivos as $slug => $o)
        <li>
          <a href="#{{ $slug }}" data-objetivo="{{ $slug }}"
             class="block h-full min-h-[56px] rounded-lg border border-slate-200 px-3 py-2.5 hover:bg-marca-50 aria-[current=true]:bg-marca-50 aria-[current=true]:text-marca-700 lg:min-h-0 lg:border-transparent lg:px-2 lg:py-2 text-slate-800">
            <span class="block break-words text-sm font-medium leading-tight">{{ $o->nombre }}</span>
            <x-progreso :pct="$o->pct" class="mt-1.5" />
            @if($o->resumen)<span class="mt-1 block text-xs text-slate-500 lg:hidden">{{ $num($o->vendido) }} de {{ $num($o->objetivo) }}</span>@endif
          </a>
        </li>
        @endforeach
      </ul>
    </nav>
    @endif
  </div>

  {{-- Resultado --}}
  <div class="min-w-0 {{ $objetivos ? 'hidden lg:block' : '' }}" id="panel-objetivos">
  @if($error)
    <div class="crm-card"><div class="empty-state">No se pudieron cargar los objetivos. Inténtalo de nuevo.</div></div>
  @elseif(! $objetivos)
    <div class="crm-card"><div class="empty-state">Sin objetivos definidos para {{ $anio }}.</div></div>
  @else

    {{-- Resumen de todos (solo PC: en móvil lo hace la lista de objetivos) --}}
    <section data-panel="" class="crm-card">
      <h2 class="p-4 pb-2 font-head font-semibold text-slate-900">Resumen {{ $anio }}</h2>
      @php $conComercial = $varios($resumen); @endphp
      <div class="table-wrapper">
        <table class="crm-table" data-tabla-movil="no">
          <thead><tr>
            <th>Objetivo</th>@if($conComercial)<th>Comercial</th>@endif<th>Progreso</th>
            <th class="td-right">Objetivo</th><th class="td-right">Vendido</th><th class="td-right">Diferencia</th>
            <th class="td-right">Incentivo</th><th class="td-right">Inc. extra</th>
          </tr></thead>
          <tbody>
            @foreach($objetivos as $slug => $o) @foreach($o->resumen as $row)
            <tr>
              <td class="!whitespace-normal min-w-[10rem] text-sm font-medium"><a href="#{{ $slug }}" class="text-marca-700 hover:underline">{{ $o->nombre }}</a></td>
              @if($conComercial)<td class="text-sm">{{ $row->NOMBRE ?? '—' }}</td>@endif
              <td class="min-w-[9rem]" data-orden="{{ $pct($row) }}"><x-progreso :pct="$pct($row)" /></td>
              <td class="td-right font-mono text-sm">{{ $num($row->OBJETIVO ?? 0) }}</td>
              <td class="td-right font-mono text-sm font-semibold">{{ $num($row->VENDIDOS ?? 0) }}</td>
              <td class="td-right font-mono text-sm"><span class="{{ $signo($row->DIFERENCIA ?? 0) }}">{{ $num($row->DIFERENCIA ?? 0) }}</span></td>
              <td class="td-right font-mono text-sm">{{ $num($row->INCENTIVO ?? 0) }}</td>
              <td class="td-right font-mono text-sm">{{ $num($row->INCENTIVO_EXTRA ?? 0) }}</td>
            </tr>
            @endforeach @endforeach
          </tbody>
        </table>
      </div>
    </section>

    {{-- Detalle de cada objetivo --}}
    @foreach($objetivos as $slug => $o)
    <section data-panel="{{ $slug }}" class="hidden space-y-4">
      <div class="crm-card p-4">
        <div class="flex items-center gap-3">
          <a href="#" class="btn btn-secondary btn-sm min-h-[40px] shrink-0 lg:hidden">‹ Objetivos</a>
          <h2 class="min-w-0 flex-1 break-words font-head font-semibold leading-tight text-slate-900">{{ $o->nombre }} <span class="font-normal text-slate-500">· {{ $anio }}</span></h2>
        </div>
        @if($o->resumen)
        <x-progreso :pct="$o->pct" class="mt-4" />
        <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
          @foreach([['Objetivo', $o->objetivo, ''], ['Vendido', $o->vendido, ''], ['Diferencia', $o->diferencia, $signo($o->diferencia)], ['Incentivo', $o->incentivo, ''], ['Incentivo extra', $o->extra, '']] as [$etq, $valor, $clase])
          <div class="rounded-lg bg-slate-50 px-3 py-2">
            <dt class="text-xs text-slate-500">{{ $etq }}</dt>
            <dd class="break-words font-mono text-sm font-semibold {{ $clase ?: 'text-slate-900' }}">{{ $num($valor) }}</dd>
          </div>
          @endforeach
        </dl>
        @if(count($o->resumen) > 1)
        <ul class="mt-4 space-y-2">
          @foreach($o->resumen as $row)
          <li class="text-sm"><span class="flex justify-between gap-3"><span class="min-w-0 break-words">{{ $row->NOMBRE ?? '—' }}</span><span class="shrink-0 font-mono text-xs text-slate-500">{{ $num($row->VENDIDOS ?? 0) }} de {{ $num($row->OBJETIVO ?? 0) }}</span></span><x-progreso :pct="$pct($row)" /></li>
          @endforeach
        </ul>
        @endif
        @endif
      </div>

      @if($o->meses)
      @php $conComercial = $varios($o->meses); @endphp
      <div class="crm-card">
        <h3 class="p-4 pb-2 font-head text-sm font-semibold text-slate-900">Mes a mes</h3>

        {{-- Móvil: tarjetas --}}
        <ul class="md:hidden divide-y divide-slate-100">
          @foreach($o->meses as $row)
          @php $m = (int) ($row->MES_NOMBRE ?? 0); $f = $futuro($m); @endphp
          <li class="px-4 py-3 {{ $anio === (int) date('Y') && $m === $mesHoy ? 'bg-marca-50' : '' }}">
            <div class="flex items-baseline justify-between gap-3">
              <span class="min-w-0 text-sm font-medium {{ $f ? 'text-slate-500' : 'text-slate-900' }}">{{ $meses[$m] ?? ($row->MES_NOMBRE ?? '—') }}@if($conComercial) <span class="block text-xs font-normal text-slate-500">{{ $row->NOMBRE ?? '' }}</span>@endif</span>
              <span class="shrink-0 font-mono text-xs text-slate-500"><strong class="text-sm {{ $f ? '' : 'text-slate-900' }}">{{ $num($row->VENDIDOS ?? 0) }}</strong> de {{ $num($row->OBJETIVO ?? 0) }}</span>
            </div>
            <x-progreso :pct="$pct($row)" :suave="$f" class="mt-1" />
            <p class="mt-1 flex flex-wrap gap-x-3 text-xs text-slate-500">
              <span>Dif. <strong class="font-mono {{ $f ? '' : $signo($row->DIFERENCIA ?? 0) }}">{{ $num($row->DIFERENCIA ?? 0) }}</strong></span>
              <span>Año ant. <strong class="font-mono">{{ $num($row->PC_INC_ANYO_ANTERIOR ?? 0) }} %</strong></span>
              <span>Incentivo <strong class="font-mono">{{ $num($row->INCENTIVO ?? 0) }}</strong></span>
            </p>
          </li>
          @endforeach
        </ul>

        {{-- Tablet y PC: tabla --}}
        <div class="hidden md:block table-wrapper" data-tabla="no">
          <table class="crm-table">
            <thead><tr>
              <th>Mes</th>@if($conComercial)<th>Comercial</th>@endif<th>Progreso</th>
              <th class="td-right">Objetivo</th><th class="td-right">Vendido</th><th class="td-right">Diferencia</th>
              <th class="td-right">% año ant.</th><th class="td-right">Incentivo</th>
            </tr></thead>
            <tbody>
              @foreach($o->meses as $row)
              @php $m = (int) ($row->MES_NOMBRE ?? 0); $f = $futuro($m); @endphp
              <tr class="{{ $anio === (int) date('Y') && $m === $mesHoy ? 'bg-marca-50' : '' }}">
                <td class="text-sm font-medium {{ $f ? 'text-slate-500' : '' }}">{{ $meses[$m] ?? ($row->MES_NOMBRE ?? '—') }}</td>
                @if($conComercial)<td class="text-xs text-slate-500">{{ $row->NOMBRE ?? '—' }}</td>@endif
                <td class="min-w-[8rem]"><x-progreso :pct="$pct($row)" :suave="$f" /></td>
                <td class="td-right font-mono text-sm">{{ $num($row->OBJETIVO ?? 0) }}</td>
                <td class="td-right font-mono text-sm font-semibold">{{ $num($row->VENDIDOS ?? 0) }}</td>
                <td class="td-right font-mono text-sm"><span class="{{ $f ? 'text-slate-500' : $signo($row->DIFERENCIA ?? 0) }}">{{ $num($row->DIFERENCIA ?? 0) }}</span></td>
                <td class="td-right font-mono text-sm">{{ $num($row->PC_INC_ANYO_ANTERIOR ?? 0) }} %</td>
                <td class="td-right font-mono text-sm">{{ $num($row->INCENTIVO ?? 0) }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
      @endif
    </section>
    @endforeach
  @endif
  </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
  function mostrar() {
    var slug = location.hash.slice(1), $p = $('[data-panel]');
    if (!$p.length) return;                       // error o año sin objetivos
    function es(atributo) { return function () { return this.getAttribute(atributo) === slug; }; }
    if (!$p.filter(es('data-panel')).length) slug = '';
    $p.addClass('hidden').filter(es('data-panel')).removeClass('hidden');
    $('[data-objetivo]').removeAttr('aria-current').filter(es('data-objetivo')).attr('aria-current', 'true');
    // Móvil y tablet: o la lista o el detalle
    $('#menu-objetivos').toggleClass('hidden lg:block', !!slug);
    $('#panel-objetivos').toggleClass('hidden lg:block', !slug);
    window.scrollTo(0, 0);
  }
  $('#sel-anio').on('change', function () {       // conserva el objetivo abierto
    location.href = '{{ route('objetivos.index') }}?anio=' + this.value + location.hash;
  });
  $(window).on('hashchange', mostrar);
  $(mostrar);
})();
</script>
@endpush
