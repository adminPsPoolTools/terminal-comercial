{{--
  Temporadas y horarios del cliente (alta y edición). Se editan en el navegador y viajan en el campo
  oculto «temporadas» (JSON); ClientesController::guardarTemporadas las guarda al enviar el formulario.
  @include('clientes._temporadas', ['temporadas' => [...]])   // [] en el alta
  'obligatorio' => true: no deja enviar sin al menos una temporada completa con una franja de horas.
--}}
@php
  $json = old('temporadas', json_encode(array_values($temporadas ?? []), JSON_UNESCAPED_UNICODE));
@endphp
<div id="temporadas" class="crm-card p-4 sm:p-5 scroll-mt-20">
  <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
    <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide">Temporadas y horarios @if(!empty($obligatorio))<span class="text-red-500">*</span>@endif</h3>
    <button type="button" id="tmp-anadir" class="btn btn-secondary btn-sm min-h-[40px]">+ Añadir temporada</button>
  </div>
  <input type="hidden" name="temporadas" id="tmp-json" value="{{ $json }}">
  <input type="hidden" name="temporadas_cargadas" value="{{ old('temporadas_cargadas', collect($temporadas ?? [])->pluck('linea')->implode(',')) }}">
  <p id="tmp-vacio" class="hidden text-sm text-slate-500">Sin temporadas. Añade una con su periodo (por ejemplo, «Verano», del 1 de junio al 30 de septiembre) y sus horarios.</p>
  <div id="tmp-lista" class="space-y-4"></div>
  <p id="tmp-error" class="{{ $errors->has('temporadas') ? '' : 'hidden' }} mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 break-words">{{ $errors->first('temporadas') }}</p>
</div>

@push('scripts')
<script>
(function () {
  var $json = $('#tmp-json'), $lista = $('#tmp-lista'), datos, obligatorio = @json(!empty($obligatorio));
  try { datos = JSON.parse($json.val() || '[]'); } catch (e) { datos = []; }
  if (!Array.isArray(datos)) datos = [];

  function guardar() { $json.val(JSON.stringify(datos)); }
  function fecha(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  // Temporada nueva ya rellena: «Temporada N», desde hoy hasta dentro de 10 años (se puede cambiar). Solo faltan las horas.
  function nueva() {
    var hoy = new Date(), fin = new Date(hoy.getFullYear() + 10, hoy.getMonth(), hoy.getDate());
    return { descripcion: 'Temporada ' + (datos.length + 1), desde: fecha(hoy), hasta: fecha(fin), horas: [{ desde: '', hasta: '' }] };
  }
  // Horarios habituales: un toque y quedan puestas las horas (luego se pueden ajustar)
  var TIPICOS = [
    { texto: 'Mañana 9–14', horas: [['09:00', '14:00']] },
    { texto: 'Tarde 16–20', horas: [['16:00', '20:00']] },
    { texto: 'Partido 9–14 y 16–20', horas: [['09:00', '14:00'], ['16:00', '20:00']] },
    { texto: 'Continuo 8–15', horas: [['08:00', '15:00']] },
    { texto: 'Todo el día 9–20', horas: [['09:00', '20:00']] }
  ];
  function mismasHoras(t, tipico) {
    return t.horas.length === tipico.horas.length && tipico.horas.every(function (h, k) { return t.horas[k].desde === h[0] && t.horas[k].hasta === h[1]; });
  }
  if (obligatorio && !datos.length) { datos.push(nueva()); guardar(); }
  function campo(label, input) {
    return $('<label class="block min-w-0">').append($('<span class="form-label">').text(label), input);
  }

  function pintarTipicos() {
    $lista.children().each(function (i) {
      var t = datos[i];
      $(this).find('[aria-pressed]').each(function (k) {
        var activo = mismasHoras(t, TIPICOS[k]);
        $(this).toggleClass('btn-primary', activo).toggleClass('btn-secondary', !activo).attr('aria-pressed', activo ? 'true' : 'false');
      });
    });
  }

  function pintar() {
    $lista.empty();
    $('#tmp-vacio').toggleClass('hidden', datos.length > 0);
    datos.forEach(function (t, i) {
      t.horas = t.horas || [];
      var $card = $('<div class="rounded-lg border border-slate-200 p-3 sm:p-4">').appendTo($lista);

      var $nombre = $('<input type="text" class="form-input" required placeholder="Verano, Invierno…">').val(t.descripcion || '')
        .on('input', function () { t.descripcion = this.value; guardar(); });
      var $desde = $('<input type="date" class="form-input" required>').val(t.desde || '')
        .on('change', function () { t.desde = this.value; guardar(); });
      var $hasta = $('<input type="date" class="form-input" required>').val(t.hasta || '')
        .on('change', function () { t.hasta = this.value; guardar(); });
      $('<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">')
        .append(campo('Temporada', $nombre), campo('Desde', $desde), campo('Hasta', $hasta)).appendTo($card);

      var $horas = $('<div class="mt-3 space-y-2">').appendTo($card);
      $('<p class="form-label !mb-0">').text('Horario').appendTo($horas);
      var $tipicos = $('<div class="flex flex-wrap gap-2">').appendTo($horas);
      TIPICOS.forEach(function (tp) {
        var activo = mismasHoras(t, tp);
        $('<button type="button" class="btn btn-sm min-h-[40px]">').text(tp.texto)
          .addClass(activo ? 'btn-primary' : 'btn-secondary').attr('aria-pressed', activo ? 'true' : 'false')
          .on('click', function () {
            t.horas = tp.horas.map(function (h) { return { desde: h[0], hasta: h[1] }; });
            guardar(); pintar(); $('#tmp-error').addClass('hidden');
          }).appendTo($tipicos);
      });
      $('<p class="text-xs text-slate-500">').text('Elige un horario o escribe las horas (puedes ajustarlas después).').appendTo($horas);
      if (!t.horas.length) $('<p class="text-xs text-slate-400">').text('Sin horas. Añade la franja de mañana, tarde…').appendTo($horas);
      t.horas.forEach(function (h, j) {
        var $de = $('<input type="time" step="900" class="form-input min-w-0 flex-1" required aria-label="Desde la hora">').val(h.desde || '')
          .on('change', function () { h.desde = this.value; guardar(); pintarTipicos(); });
        var $a = $('<input type="time" step="900" class="form-input min-w-0 flex-1" required aria-label="Hasta la hora">').val(h.hasta || '')
          .on('change', function () { h.hasta = this.value; guardar(); pintarTipicos(); });
        var $quitar = $('<button type="button" class="btn btn-secondary min-h-[40px] shrink-0 px-3" title="Quitar esta franja" aria-label="Quitar esta franja">✕</button>')
          .on('click', function () { t.horas.splice(j, 1); guardar(); pintar(); });
        $('<div class="flex items-center gap-2 sm:max-w-md">').append($de, $('<span class="text-sm text-slate-400">').text('a'), $a, $quitar).appendTo($horas);
      });

      $('<div class="mt-3 flex flex-wrap justify-between gap-2">').append(
        $('<button type="button" class="btn btn-secondary btn-sm min-h-[40px]">+ Añadir horas</button>').on('click', function () {
          var ult = t.horas[t.horas.length - 1];
          t.horas.push(ult ? { desde: '16:00', hasta: '19:00' } : { desde: '09:00', hasta: '14:00' });
          guardar(); pintar();
          $lista.children().eq(i).find('input[type=time]').eq(-2).trigger('focus');
        }),
        $('<button type="button" class="btn btn-sm min-h-[40px] text-red-600 hover:bg-red-50">Quitar temporada</button>').on('click', function () {
          if (!confirm('¿Quitar la temporada «' + (t.descripcion || 'sin nombre') + '» y sus horarios? Se borrará al guardar.')) return;
          datos.splice(i, 1); guardar(); pintar();
        })
      ).appendTo($card);
    });
  }

  $('#tmp-anadir').on('click', function () {
    datos.push(nueva());
    guardar(); pintar();
    $lista.children().last().find('input[type=time]').first().trigger('focus');
  });

  // Una franja con «desde» posterior a «hasta» no se guardaría: se avisa antes de enviar
  $json.closest('form').on('submit', function (e) {
    var mal = datos.some(function (t) { return (t.horas || []).some(function (h) { return h.desde && h.hasta && h.desde >= h.hasta; }); })
      || datos.some(function (t) { return t.desde && t.hasta && t.desde > t.hasta; });
    if (mal) { e.preventDefault(); alert('Revisa las temporadas: hay una fecha u hora de inicio posterior a la de fin.'); document.getElementById('temporadas').scrollIntoView(); return; }
    // En el alta hace falta al menos una temporada con nombre, fechas y una franja de horas
    var completa = datos.some(function (t) {
      return (t.descripcion || '').trim() && t.desde && t.hasta && (t.horas || []).some(function (h) { return h.desde && h.hasta && h.desde < h.hasta; });
    });
    if (obligatorio && !completa) {
      e.preventDefault();
      $('#tmp-error').text('Pon el horario del cliente: elige uno de los botones (Mañana, Tarde, Partido…) o escribe las horas.').removeClass('hidden');
      document.getElementById('temporadas').scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (!datos.length) $('#tmp-anadir').trigger('click');
      else $lista.find('input[type=time]').filter(function () { return !this.value; }).first().trigger('focus');
    } else {
      $('#tmp-error').addClass('hidden');
    }
  });

  pintar();
})();
</script>
@endpush
