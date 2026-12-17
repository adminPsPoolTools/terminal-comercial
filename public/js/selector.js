/*
 * Selector con buscador (CRM Comercial Ps-pool).
 * Uso: <select data-buscable class="form-select">…</select>
 *
 * El <select> original sigue siendo el que guarda el valor (oculto): .val(), name y el evento
 * change funcionan igual, y si se cambian sus <option> por AJAX la lista se actualiza sola.
 *  - data-vacio="Elige antes una provincia": aviso cuando solo tiene la opción «Todas».
 *  - Con «multiple» se marcan varias sin cerrar la lista y salen debajo como etiquetas que se quitan
 *    con ×. data-placeholder="Elegir acciones…": texto cuando no hay ninguna.
 * Teclado: flechas, Intro y Escape. La búsqueda no distingue tildes ni mayúsculas.
 */
(function () {
  'use strict';
  var n = 0, abierto = null;
  function normalizar(s) {
    return String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
  }
  function crear(tag, clase, attrs) {
    var e = document.createElement(tag); e.className = clase;
    for (var k in attrs || {}) e.setAttribute(k, attrs[k]);
    return e;
  }

  function montar(sel) {
    if (sel.__selector) return;
    sel.__selector = true;
    var id = 'selector-' + (++n), multi = sel.multiple;
    var etiqueta = sel.id ? document.querySelector('label[for="' + sel.id + '"]') : null;
    var nombre = etiqueta ? etiqueta.textContent.trim() : 'Seleccionar';

    var caja = crear('div', 'relative w-full');
    var boton = crear('button', 'selector-btn form-select truncate text-left', { type: 'button', id: id, 'aria-haspopup': 'listbox', 'aria-expanded': 'false' });
    var panel = crear('div', 'absolute left-0 right-0 top-full z-40 mt-1 hidden min-w-full rounded-lg border border-slate-200 bg-white shadow-xl' + (multi ? '' : ' sm:right-auto sm:w-72'));
    var zona = crear('div', 'border-b border-slate-100 p-2');
    var input = crear('input', 'form-input', { type: 'text', placeholder: 'Buscar…', role: 'combobox', autocomplete: 'off', autocorrect: 'off', spellcheck: 'false', enterkeyhint: 'done',
      'aria-label': 'Buscar en ' + nombre.toLowerCase(), 'aria-controls': id + '-lista', 'aria-expanded': 'true', 'aria-autocomplete': 'list' });
    var lista = crear('ul', 'max-h-60 overflow-y-auto overscroll-contain py-1', { id: id + '-lista', role: 'listbox', 'aria-label': nombre });
    zona.appendChild(input); panel.appendChild(zona); panel.appendChild(lista);
    sel.parentNode.insertBefore(caja, sel);
    caja.appendChild(sel); caja.appendChild(boton); caja.appendChild(panel);
    sel.classList.add('hidden');
    var etiquetas = null;
    if (multi) {
      lista.setAttribute('aria-multiselectable', 'true');
      etiquetas = crear('ul', 'mt-2 flex flex-wrap gap-2 empty:hidden', { 'aria-label': nombre + ': elegidas' });
      caja.parentNode.insertBefore(etiquetas, caja.nextSibling);
      var pie = crear('div', 'border-t border-slate-100 p-2');
      var listo = crear('button', 'btn btn-secondary w-full justify-center min-h-[40px]', { type: 'button' });
      listo.textContent = 'Listo';
      listo.addEventListener('click', function () { cerrar(true); });
      pie.appendChild(listo); panel.appendChild(pie);
    }
    if (etiqueta) etiqueta.htmlFor = id;

    var activo = -1;

    function pintarBoton() {
      if (multi) { pintarMulti(); return; }
      var o = sel.options[sel.selectedIndex], t = o ? o.textContent.trim() : '';
      boton.textContent = t || '—';
      boton.title = t;
      boton.setAttribute('aria-label', nombre + ': ' + t);
      boton.disabled = sel.disabled;
    }
    function pintarMulti() {
      var elegidas = Array.prototype.filter.call(sel.options, function (o) { return o.selected; });
      var t = elegidas.length ? 'Selección: ' + elegidas.length : (sel.getAttribute('data-placeholder') || 'Elegir…');
      boton.textContent = t;
      boton.setAttribute('aria-label', nombre + ': ' + t);
      boton.disabled = sel.disabled;
      etiquetas.textContent = '';
      elegidas.forEach(function (o) {
        var texto = o.textContent.trim(), li = crear('li', 'max-w-full');
        var b = crear('button', 'flex min-h-[40px] max-w-full items-center gap-2 rounded-lg bg-marca-50 px-3 py-1 text-left text-sm font-medium text-marca-700 hover:bg-marca-100 lg:min-h-[32px]', { type: 'button', 'aria-label': 'Quitar ' + texto });
        var s = crear('span', 'min-w-0 break-words'), x = crear('span', 'shrink-0 text-base leading-none', { 'aria-hidden': 'true' });
        s.textContent = texto; x.textContent = '×';
        b.appendChild(s); b.appendChild(x); li.appendChild(b); etiquetas.appendChild(li);
        b.addEventListener('click', function () {
          o.selected = false;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          boton.focus({ preventScroll: true });
        });
      });
    }
    function estiloOpcion(li, es) {
      li.className = 'flex min-h-[40px] cursor-pointer items-center justify-between gap-2 px-3 py-2 text-sm hover:bg-marca-50 lg:min-h-0 ' + (es ? 'font-semibold text-marca-700' : 'text-slate-700');
      li.setAttribute('aria-selected', es);
      var m = li.querySelector('[data-marca]');
      if (es && !m) { m = crear('span', 'shrink-0', { 'aria-hidden': 'true', 'data-marca': '' }); m.textContent = '✓'; li.appendChild(m); }
      else if (!es && m) m.remove();
    }
    function marcar(i) {
      var f = lista.querySelectorAll('[role=option]');
      if (f[activo]) f[activo].classList.remove('bg-marca-50');
      activo = f.length ? Math.max(0, Math.min(i, f.length - 1)) : -1;
      if (activo < 0) { input.removeAttribute('aria-activedescendant'); return; }
      f[activo].classList.add('bg-marca-50');
      input.setAttribute('aria-activedescendant', f[activo].id);
      // Solo se mueve la lista, nunca la página
      var li = f[activo];
      if (li.offsetTop < lista.scrollTop) lista.scrollTop = li.offsetTop;
      else if (li.offsetTop + li.offsetHeight > lista.scrollTop + lista.clientHeight) lista.scrollTop = li.offsetTop + li.offsetHeight - lista.clientHeight;
    }
    function aviso(texto) {
      var li = crear('li', 'px-3 py-3 text-sm text-slate-500', { role: 'presentation' });
      li.textContent = texto; lista.appendChild(li);
    }
    function pintarLista() {
      var palabras = normalizar(input.value).split(' ').filter(Boolean), elegido = 0, v = 0;
      lista.textContent = '';
      lista.style.position = 'relative';
      Array.prototype.forEach.call(sel.options, function (o, i) {
        var t = normalizar(o.textContent);
        if (!palabras.every(function (p) { return t.indexOf(p) !== -1; })) return;
        var es = multi ? o.selected : i === sel.selectedIndex;
        var li = crear('li', '', { role: 'option', id: id + '-o' + i });
        li.textContent = o.textContent.trim();
        li.__indice = i;
        estiloOpcion(li, es);
        if (es && !multi) elegido = v;
        lista.appendChild(li); v++;
      });
      if (!v) aviso('Sin resultados.');
      else if (sel.options.length < 2 && sel.getAttribute('data-vacio')) aviso(sel.getAttribute('data-vacio'));
      activo = -1;
      marcar(palabras.length ? 0 : elegido);
    }
    function abrir() {
      if (abierto) abierto();
      input.value = '';
      panel.classList.remove('hidden');
      panel.style.left = panel.style.right = '';
      if (panel.getBoundingClientRect().right > document.documentElement.clientWidth - 8) { panel.style.left = 'auto'; panel.style.right = '0'; }
      boton.setAttribute('aria-expanded', 'true');
      abierto = cerrar;
      pintarLista();
      input.focus();
    }
    function cerrar(devolver) {
      panel.classList.add('hidden');
      boton.setAttribute('aria-expanded', 'false');
      abierto = null;
      if (devolver === true) boton.focus({ preventScroll: true });
    }
    function elegir(li) {
      if (!li || li.__indice === undefined) return;
      if (multi) {   // marca o desmarca y la lista sigue abierta
        var o = sel.options[li.__indice];
        o.selected = !o.selected;
        estiloOpcion(li, o.selected);
        marcar(Array.prototype.indexOf.call(lista.querySelectorAll('[role=option]'), li));
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        return;
      }
      var cambia = sel.selectedIndex !== li.__indice;
      sel.selectedIndex = li.__indice;
      pintarBoton(); cerrar(true);
      if (cambia) sel.dispatchEvent(new Event('change', { bubbles: true }));
    }

    boton.addEventListener('click', function () { panel.classList.contains('hidden') ? abrir() : cerrar(true); });
    boton.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown') { e.preventDefault(); abrir(); } });
    input.addEventListener('input', pintarLista);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); marcar(activo + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(activo - 1); }
      else if (e.key === 'Enter') { e.preventDefault(); elegir(lista.querySelectorAll('[role=option]')[activo]); }
      else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cerrar(true); }
      else if (e.key === 'Tab') cerrar();
    });
    lista.addEventListener('click', function (e) { elegir(e.target.closest('[role=option]')); });
    document.addEventListener('click', function (e) { if (abierto === cerrar && !caja.contains(e.target)) cerrar(); });
    sel.addEventListener('change', pintarBoton);
    new MutationObserver(function () { pintarBoton(); if (abierto === cerrar) pintarLista(); })
      .observe(sel, { childList: true, attributes: true, attributeFilter: ['disabled'] });
    pintarBoton();
  }

  function todos() { document.querySelectorAll('select[data-buscable]').forEach(montar); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', todos); else todos();
  window.CRM = window.CRM || {};
  window.CRM.selectores = todos;   // para los que lleguen por AJAX
})();
