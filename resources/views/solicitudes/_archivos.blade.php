{{-- Archivos adjuntos de la solicitud. $archivos: lista de ApiService::archivosDe(); el input va dentro de un form multipart. --}}
@php $archivos = $archivos ?? []; @endphp
<div class="crm-card p-4 sm:p-5">
  <h3 class="font-head font-semibold text-xs text-slate-400 uppercase tracking-wide mb-3">Archivos adjuntos</h3>

  @if(count($archivos))
    {{-- Fotos: miniatura pequeña con la imagen entera dentro del cuadro. Resto: botón. --}}
    <div class="mb-4 flex flex-wrap items-start gap-3">
      @foreach($archivos as $a)
        @if($a->esImagen)
          <a href="{{ $a->url }}" target="_blank" rel="noopener" title="Abrir {{ $a->nombre }}"
             class="flex h-24 w-24 sm:h-28 sm:w-28 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1 hover:border-marca-500">
            <img src="{{ $a->url }}" alt="{{ $a->nombre }}" loading="lazy" decoding="async" class="max-h-full max-w-full object-contain">
          </a>
        @else
          <a href="{{ $a->url }}" target="_blank" rel="noopener" title="Abrir {{ $a->nombre }}"
             class="flex h-24 w-24 sm:h-28 sm:w-28 flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white p-2 text-center hover:border-marca-500 hover:bg-marca-50">
            <svg class="h-8 w-8 {{ $a->extension === 'pdf' ? 'text-red-600' : 'text-marca-700' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5"/></svg>
            <span class="text-xs font-semibold text-slate-700">Archivo {{ strtoupper($a->extension ?: '') }}</span>
          </a>
        @endif
      @endforeach
    </div>
  @endif

  <label for="sol-archivos" class="flex min-h-[56px] cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-marca-200 bg-marca-50 px-4 py-3 text-sm font-semibold text-marca-700 hover:border-marca-500">
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h3l2-3h8l2 3h3v13H3z"/><circle cx="12" cy="13" r="4"/></svg>
    <span id="sol-archivos-texto" class="min-w-0 truncate">{{ count($archivos) ? 'Añadir más fotos o archivos' : 'Hacer foto o adjuntar archivos (PDF…)' }}</span>
  </label>
  {{-- Sin "capture": así el móvil ofrece cámara, galería y archivos --}}
  <input id="sol-archivos" type="file" name="archivos[]" multiple class="sr-only"
         accept="image/*,application/pdf,.pdf,.doc,.docx,.xls,.xlsx,.odt,.ods,.txt">
  <div id="sol-archivos-vista" class="mt-3 hidden flex-wrap gap-3"></div>
  <p class="mt-2 text-xs text-slate-400">Hasta 10 archivos de 10 MB cada uno.</p>
</div>

@push('scripts')
<script>
document.getElementById('sol-archivos').addEventListener('change', function () {
  var caja = document.getElementById('sol-archivos-vista'), fs = this.files || [];
  caja.innerHTML = '';
  document.getElementById('sol-archivos-texto').textContent = fs.length
    ? (fs.length === 1 ? fs[0].name : fs.length + ' archivos seleccionados')
    : 'Hacer foto o adjuntar archivos (PDF…)';
  for (var i = 0; i < fs.length; i++) {
    var f = fs[i], d = document.createElement('div');
    d.className = 'flex h-24 w-24 sm:h-28 sm:w-28 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1';
    if (/^image\/(jpeg|png|gif|webp|bmp)$/.test(f.type)) {
      var img = document.createElement('img');
      img.src = URL.createObjectURL(f); img.alt = f.name; img.className = 'max-h-full max-w-full object-contain';
      d.appendChild(img);
    } else {
      var t = document.createElement('span');
      t.className = 'text-xs font-semibold text-slate-700 text-center';
      t.textContent = 'Archivo ' + (f.name.split('.').pop() || '').toUpperCase();
      d.appendChild(t);
    }
    caja.appendChild(d);
  }
  caja.classList.toggle('hidden', !fs.length); caja.classList.toggle('flex', !!fs.length);
});
</script>
@endpush
