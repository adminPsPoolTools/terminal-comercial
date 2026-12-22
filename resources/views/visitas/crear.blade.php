@extends('layouts.app')
{{-- Alta de visita y, con $visita, su modificación (VisitasController::crear / editar) --}}
@php
  $v = $visita ?? null;
  $cod = fn ($x) => \App\Http\Controllers\ClientesController::codigoCliente($x ?? '');
  // Valor elegido de cada desplegable: lo que se envió (si vuelve con error), lo que tiene la visita o el de por defecto
  $sel = [
    'tipo'           => (string) old('tipo', $v ? $cod($v->TIPO ?? '1') : '1'),
    'proyecto'       => (string) old('proyecto', $v ? $cod($v->PROYECTO ?? '1') : '1'),
    'motivo'         => (string) old('motivo', $v ? $cod($v->MOTIVO ?? '') : ''),
    'contacto'       => (string) old('contacto', $v ? $cod($v->CONTACTO ?? '') : ''),
    'lineaDireccion' => (string) old('lineaDireccion', $v ? $cod($v->LINEADIRECCIONCLIENTE ?? '') : ''),
  ];
  $selAcciones = array_map('strval', (array) old('acciones', $accionesVisita ?? []));
  $selAsuntos  = array_map('strval', (array) old('asuntos', $asuntosVisita ?? []));
  $volver = $v
    ? route('visitas.detalle', array_filter(['codigo' => $codigo, 'desde' => ($desde ?? '') ?: null]))
    : ($cliente ? route('clientes.detalle', $cliente) : route('visitas.index'));
@endphp
@section('title', $v ? 'Modificar visita ' . $codigo : 'Nueva visita')
@section('page-title', $v ? 'Modificar visita comercial ' . $codigo : 'Nueva visita comercial')

@section('content')
<div class="space-y-4 max-w-3xl">

  @if(session('error'))
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm font-medium">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
  @endif

  <div class="crm-card p-4 flex items-start gap-4">
    <div class="flex-1 min-w-0">
      @if($v)
        <p class="text-xs text-slate-400 mb-0.5">Visita comercial · <span class="font-mono font-semibold text-slate-600">{{ $codigo }}</span></p>
        <p class="font-head font-bold text-lg text-slate-900 leading-tight break-words">{{ $clienteNombre ?: 'Cliente ' . $cliente }}</p>
        <p class="text-xs text-slate-500 mt-1">Cliente <span class="font-mono">{{ $cliente }}</span> · Fecha: <strong>{{ $v->FECHA ?? '—' }}</strong>@if(!empty($v->HORA)) · Hora: <strong>{{ substr($v->HORA, 0, 5) }}</strong>@endif</p>
      @else
        <p class="text-sm text-slate-500">Rellena los datos de la nueva visita comercial.</p>
      @endif
    </div>
    <a href="{{ $volver }}" class="btn btn-secondary btn-sm shrink-0">← Volver</a>
  </div>

  <form id="form-visita" method="POST" action="{{ $v ? route('visitas.actualizar', $codigo) : route('visitas.store') }}" class="space-y-4">
    @csrf
    @if($v)
      @if(($desde ?? '') === 'cliente')<input type="hidden" name="desde" value="cliente">@endif
    @elseif($cliente)
      <input type="hidden" name="cliente" value="{{ $cliente }}">
    @else
      @include('partials.elegir-cliente', ['form' => 'form-visita', 'origen' => 'visitas'])
    @endif

    {{-- Fecha, hora, tipo, proyecto --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Datos generales</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
          <label class="form-label">Fecha <span class="text-red-500">*</span></label>
          @if($v)
          <input type="date" class="form-input bg-slate-50" value="{{ substr((string) ($v->FECHA ?? ''), 0, 10) }}" disabled title="La fecha no se puede cambiar">
          @else
          <input type="date" name="fecha" class="form-input" value="{{ date('Y-m-d') }}" required>
          @endif
        </div>
        <div>
          <label class="form-label">Hora <span class="text-red-500">*</span></label>
          @if($v)
          <input type="time" class="form-input bg-slate-50" value="{{ substr((string) ($v->HORA ?? ''), 0, 5) }}" disabled title="La hora no se puede cambiar">
          @else
          <input type="time" name="hora" class="form-input" value="{{ date('H:i') }}" required>
          @endif
        </div>
        <div>
          <label class="form-label">Tipo</label>
          <select name="tipo" class="form-select">
            @foreach(['0' => 'Telefónica', '1' => 'Directa', '2' => 'Correo'] as $valor => $t)
              <option value="{{ $valor }}" @selected($sel['tipo'] === (string) $valor)>{{ $t }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label">Proyecto</label>
          <select name="proyecto" class="form-select">
            <option value="1" @selected($sel['proyecto'] !== '51')>Ps-Pool</option>
            <option value="51" @selected($sel['proyecto'] === '51')>PS-Water</option>
          </select>
        </div>
      </div>
    </div>

    {{-- Motivo, contacto, delegación --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Motivo y contacto</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="form-label" for="sel-motivo">Motivo</label>
          <select id="sel-motivo" name="motivo" data-buscable class="form-select">
            <option value="">— Sin motivo —</option>
            @foreach($motivos as $m)
              <option value="{{ $m->CODIGO ?? '' }}" @selected($sel['motivo'] !== '' && $sel['motivo'] === $cod($m->CODIGO ?? ''))>{{ $m->DESCRIPCION_MOTIVO ?? $m->CODIGO ?? '' }}</option>
            @endforeach
          </select>
        </div>
        @if(!empty($contactos) || ! $cliente)
        <div>
          <label class="form-label" for="sel-contacto">Contacto</label>
          <select id="sel-contacto" name="contacto" data-buscable data-vacio="Elige antes el cliente." class="form-select">
            <option value="">— Sin contacto —</option>
            @foreach($contactos as $c)
              <option value="{{ $c->CODIGO ?? $c->CONTACTO ?? '' }}" @selected($sel['contacto'] !== '' && $sel['contacto'] === $cod($c->CODIGO ?? $c->CONTACTO ?? ''))>{{ $c->NOMBRE ?? $c->CONTACTO ?? '—' }}</option>
            @endforeach
          </select>
        </div>
        @endif
        @if(!empty($direcciones) || ! $cliente)
        <div>
          <label class="form-label" for="sel-delegacion">Delegación</label>
          <select id="sel-delegacion" name="lineaDireccion" data-buscable data-vacio="Elige antes el cliente." class="form-select">
            <option value="">— Principal —</option>
            @foreach($direcciones as $d)
              <option value="{{ $d->LINEA ?? $d->CODIGO ?? '' }}" @selected($sel['lineaDireccion'] !== '' && $sel['lineaDireccion'] === $cod($d->LINEA ?? $d->CODIGO ?? ''))>{{ $d->DESCRIPCION ?? $d->DIRECCION ?? '—' }}</option>
            @endforeach
          </select>
        </div>
        @endif
      </div>
      <div class="mt-4">
        <label class="form-label">Comentario del motivo</label>
        <textarea name="comentario_motivo" rows="3" class="form-input" placeholder="Describe el motivo de la visita...">{{ old('comentario_motivo', $v->COMENTARIO_MOTIVO ?? '') }}</textarea>
      </div>
    </div>

    {{-- Acciones y asuntos tratados: listas con buscador, se pueden elegir varias --}}
    @if(!empty($acciones) || !empty($asuntos))
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Acciones y asuntos tratados</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @if(!empty($acciones))
        <div>
          <label class="form-label" for="sel-acciones">Acciones</label>
          <select id="sel-acciones" name="acciones[]" multiple data-buscable data-placeholder="Elegir acciones…" class="form-select">
            @foreach($acciones as $a)
              @continue(trim((string) ($a->CODIGO ?? '')) === '')
              <option value="{{ $a->CODIGO }}" @selected(in_array($cod($a->CODIGO), $selAcciones, true))>{{ $a->DESCRIPCION_ACCION ?? $a->CODIGO }}</option>
            @endforeach
          </select>
        </div>
        @endif
        @if(!empty($asuntos))
        <div>
          <label class="form-label" for="sel-asuntos">Asuntos tratados</label>
          <select id="sel-asuntos" name="asuntos[]" multiple data-buscable data-placeholder="Elegir asuntos…" class="form-select">
            @foreach($asuntos as $a)
              @continue(trim((string) ($a->CODIGO ?? '')) === '')
              <option value="{{ $a->CODIGO }}" @selected(in_array($cod($a->CODIGO), $selAsuntos, true))>{{ $a->DESCRIPCION_ASUNTO ?? $a->CODIGO }}</option>
            @endforeach
          </select>
        </div>
        @endif
      </div>
    </div>
    @endif

    {{-- Comentario general --}}
    <div class="crm-card p-5">
      <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-4 pb-2 border-b border-slate-100">Comentario general</h3>
      <textarea name="comentario" rows="4" class="form-input" placeholder="Comentario sobre la visita...">{{ old('comentario', $v->COMENTARIO ?? '') }}</textarea>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
      <a href="{{ $volver }}" class="btn btn-secondary justify-center min-h-[44px]">Cancelar</a>
      <button type="submit" id="btn-guardar" class="btn btn-primary justify-center min-h-[44px] sm:min-w-[10rem]">{{ $v ? 'Guardar cambios' : 'Guardar visita' }}</button>
    </div>
  </form>

</div>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('form-visita');
  form.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;   // falta elegir el cliente (partials/elegir-cliente)
    var b = document.getElementById('btn-guardar'); b.disabled = true; b.textContent = 'Guardando…';
  });
  // Cliente elegido en el buscador: se cargan sus contactos y delegaciones
  var anteriores = { contacto: @json((string) old('contacto')), lineaDireccion: @json((string) old('lineaDireccion')) };
  function rellenar(sel, opciones, vacio) {
    if (!sel) return;
    sel.textContent = '';
    sel.appendChild(new Option(vacio, ''));
    opciones.forEach(function (o) { sel.appendChild(new Option(o.texto, o.valor, false, o.valor === anteriores[sel.name])); });
  }
  form.addEventListener('cliente:elegido', function (e) {
    var codigo = e.detail.codigo, c = document.getElementById('sel-contacto'), d = document.getElementById('sel-delegacion');
    rellenar(c, [], '— Sin contacto —'); rellenar(d, [], '— Principal —');
    if (!codigo) return;
    $.getJSON('{{ route("visitas.datos-cliente") }}', { cliente: codigo }).done(function (r) {
      if ($('#cli-codigo').val() !== codigo) return;
      rellenar(c, r.contactos, '— Sin contacto —'); rellenar(d, r.direcciones, '— Principal —');
      anteriores = {};
    });
  });
})();
</script>
@endpush
