{{-- Un listado AJAX no se ha podido cargar: se dice por qué ($que: «las solicitudes», «las visitas»…) --}}
<div class="px-4 py-12 text-center">
  <p class="font-medium text-slate-900">No se han podido cargar {{ $que }}.</p>
  <p class="mx-auto mt-1 max-w-xl break-words text-sm text-slate-500">{{ $fallo }}</p>
</div>
