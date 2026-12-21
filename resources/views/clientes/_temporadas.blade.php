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
  function campo(label, input) {
    return $('<label class="block min-w-0">').append($('<span class="form-label">').text(label), input);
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
      if (!t.horas.length) $('<p class="text-xs text-slate-400">').text('Sin horas. Añade la franja de mañana, tarde…').appendTo($horas);
      t.horas.forEach(function (h, j) {
        var $de = $('<input type="time" class="form-input min-w-0 flex-1" required aria-label="Desde la hora">').val(h.desde || '')
          .on('change', function () { h.desde = this.value; guardar(); });
        var $a = $('<input type="time" class="form-input min-w-0 flex-1" required aria-label="Hasta la hora">').val(h.hasta || '')
          .on('change', function () { h.hasta = this.value; guardar(); });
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
    datos.push({ descripcion: '', desde: '', hasta: '', horas: [{ desde: '09:00', hasta: '14:00' }] });
    guardar(); pintar();
    $lista.children().last().find('input').first().trigger('focus');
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
      $('#tmp-error').text('Añade al menos una temporada con su nombre, fechas y una franja de horas (por ejemplo, «Todo el año» de 09:00 a 14:00).').removeClass('hidden');
      document.getElementById('temporadas').scrollIntoView({ behavior: 'smooth', block: 'start' });
      if (!datos.length) $('#tmp-anadir').trigger('click');
    } else {
      $('#tmp-error').addClass('hidden');
    }
  });

  pintar();
})();
</script>
@endpush
