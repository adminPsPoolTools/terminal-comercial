// Diagnóstico de desbordamiento horizontal: añade <pre id="diag"> con el ancho del viewport,
// el ancho con scroll del documento y los elementos visibles que sobresalen por la derecha.
setTimeout(function () {
  var w = document.documentElement, out = [];
  document.querySelectorAll('body *').forEach(function (e) {
    if (e.closest('.table-wrapper') && e.closest('.table-wrapper') !== e) return; // dentro de un wrapper con scroll: es normal
    var r = e.getBoundingClientRect();
    if (r.width > 0 && r.right > w.clientWidth + 1 && out.length < 10) {
      out.push((e.id ? '#' + e.id : e.tagName.toLowerCase() + '.' + String(e.className).slice(0, 60)) +
               ' right=' + Math.round(r.right) + ' width=' + Math.round(r.width));
    }
  });
  var d = document.createElement('pre');
  d.id = 'diag';
  d.style.display = 'none';
  d.textContent = 'viewport=' + w.clientWidth + ' scroll=' + w.scrollWidth +
    (w.scrollWidth > w.clientWidth ? '  DESBORDA' : '  OK') + (out.length ? '\n' + out.join('\n') : '');
  document.body.appendChild(d);
}, 2500);
