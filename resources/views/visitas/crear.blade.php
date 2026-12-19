@extends('layouts.app')
@section('title', 'Nueva visita')
@section('page-title', 'Nueva visita comercial')

@section('content')
<div class="space-y-4 max-w-3xl">

  @if(session('error'))
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm font-medium">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-red-700 text-sm">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
  @endif

  <div class="crm-card p-4 flex items-start gap-4">
    <p class="flex-1 min-w-0 text-sm text-slate-500">Rellena los datos de la nueva visita comercial.</p>
    <a href="{{ $cliente ? route('clientes.detalle', $cliente) : route('visitas.index') }}" class="btn btn-secondary btn-sm shrink-0">← Volver</a>
  </div>

  <form id="form-visita" method="POST" action="{{ route('visitas.store') }}" class="space-y-4">
    @csrf
    @if($cliente)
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
          <input type="date" name="fecha" class="form-input" value="{{ date('Y-m-d') }}" required>
        </div>
        <div>
          <label class="form-label">Hora <span class="text-red-500">*</span></label>
          <input type="time" name="hora" class="form-input" value="{{ date('H:i') }}" required>
        </div>
        <div>
          <label class="form-label">Tipo</label>
          <select name="tipo" class="form-select">
            @foreach(['0' => 'Telefónica', '1' => 'Directa', '2' => 'Correo'] as $v => $t)
              <option value="{{ $v }}" @selected((string) old('tipo', '1') === (string) $v)>{{ $t }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label">Proyecto</label>
          <select name="proyecto" class="form-select">
            <option value="1">Ps-Pool</option>
            <option value="51">PS-Water</option>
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
              <option value="{{ $m->CODIGO ?? '' }}" @selected(old('motivo') !== null && (string) old('motivo') === (string) ($m->CODIGO ?? ''))>{{ $m->DESCRIPCION_MOTIVO ?? $m->CODIGO ?? '' }}</option>
            @endforeach
          </select>
        </div>
        @if(!empty($contactos) || ! $cliente)
        <div>
          <label class="form-label" for="sel-contacto">Contacto</label>
          <select id="sel-contacto" name="contacto" data-buscable data-vacio="Elige antes el cliente." class="form-select">
            <option value="">— Sin contacto —</option>
            @foreach($contactos as $c)
              <option value="{{ $c->CODIGO ?? $c->CONTACTO ?? '' }}" @selected(old('contacto') !== null && (string) old('contacto') === (string) ($c->CODIGO ?? $c->CONTACTO ?? ''))>{{ $c->NOMBRE ?? $c->CONTACTO ?? '—' }}</option>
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
              <option value="{{ $d->LINEA ?? $d->CODIGO ?? '' }}" @selected(old('lineaDireccion') !== null && (string) old('lineaDireccion') === (string) ($d->LINEA ?? $d->CODIGO ?? ''))>{{ $d->DESCRIPCION ?? $d->DIRECCION ?? '—' }}</option>
            @endforeach
          </select>
        </div>
        @endif
      </div>
      <div class="mt-4">
        <label class="form-label">Comentario del motivo</label>
        <textarea name="comentario_motivo" rows="3" class="form-input" placeholder="Describe el motivo de la visita...">{{ old('comentario_motivo') }}</textarea>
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
              <option value="{{ $a->CODIGO }}" @selected(in_array((string) $a->CODIGO, (array) old('acciones', [])))>{{ $a->DESCRIPCION_ACCION ?? $a->CODIGO }}</option>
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
              <option value="{{ $a->CODIGO }}" @selected(in_array((string) $a->CODIGO, (array) old('asuntos', [])))>{{ $a->DESCRIPCION_ASUNTO ?? $a->CODIGO }}</option>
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
      <textarea name="comentario" rows="4" class="form-input" placeholder="Comentario sobre la visita...">{{ old('comentario') }}</textarea>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
      <a href="{{ $cliente ? route('clientes.detalle', $cliente) : route('visitas.index') }}" class="btn btn-secondary justify-center min-h-[44px]">Cancelar</a>
      <button type="submit" id="btn-guardar" class="btn btn-primary justify-center min-h-[44px] sm:min-w-[10rem]">Guardar visita</button>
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
