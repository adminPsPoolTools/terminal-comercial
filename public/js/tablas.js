/*
 * Ordenar y buscar en las tablas del terminal (CRM Comercial Ps-pool).
 *
 * Se aplica solo a toda <table class="crm-table"> con <thead>, también a las que llegan por AJAX:
 *  - Clic (o Intro) en una cabecera → ordena por esa columna (asc/desc). Entiende fechas dd/mm/aaaa,
 *    horas, importes "1.234,56 €", días ("-3 días", "Hoy") y textos con números ("Art 2" < "Art 10").
 *  - Buscador rápido encima del listado (si hay 5 filas o más): filtra la tabla y, si el listado
 *    tiene versión en tarjetas para móvil (<ul class="md:hidden">), también las tarjetas.
 *  - En móvil, un selector «Ordenar por…» ordena también las tarjetas.
 *  - Si el listado NO tiene tarjetas propias, en móvil la tabla se pinta como tarjetas (clase
 *    crm-table-movil + data-label con el título de cada columna; estilos en app.css).
 *    Para dejarla como tabla con scroll: data-tabla-movil="no".
 *
 * Exclusiones:
 *  - data-tabla="no" en la tabla o en un contenedor.
 *  - Contenedores con buscador propio (.tab-search, initCrmTable).
 *  - Columnas: th vacío o con data-orden="no" (y celdas con <input>) no se ordenan.
 *  - Filas con colspan (totales, separadores) se quedan fijas al final. En las tarjetas de móvil,
 *    la de totales va la última y lleva data-fija (<li data-fija>).
 * Páginas: toda tabla con más de 10 filas se pagina sola, con selector «10 / 20 / 50 / Todos» que se recuerda
 *  (localStorage crm:porPagina). Sin paginar: data-paginar="no" o filas con campos de formulario.
 *  Buscar y ordenar actúan sobre todas las filas.
 *  Si el servidor envía los datos por bloques: data-base="100" (filas de bloques anteriores),
 *  data-hay-mas (queda otro bloque) y data-desde-final (empezar en la última página). Al pasar del
 *  principio o del final, la tabla lanza el evento «crm:bloque» con detail 1 o -1.
 * Filtros de la pantalla: con data-filtrable, marcar tr.__fuera = true en las filas que sobran y lanzar
 *  el evento «crm:filtrar» en la tabla (ver solicitudes/index). Se combina con el buscador y las páginas.
 * Valor de orden explícito en una celda: <td data-orden="20261217">.
 * Sin buscador (solo ordenar): data-sin-buscador. Tablas agrupadas (un <tbody> por grupo con su fila
 *  .fila-grupo): data-agrupada; ordena dentro de cada grupo y los grupos entre sí (ver listados/clientes-provincia).
 */
(function () {
  'use strict';

  var MIN_FILAS_BUSCADOR = 5;
  var TAM_PAGINA = 10, TAMANOS = [10, 20, 50, 0];   // 0 = todos
  function tamGuardado() {
    var t = null;
    try { t = localStorage.getItem('crm:porPagina'); } catch (e) {}
    return t !== null && TAMANOS.indexOf(+t) !== -1 ? +t : TAM_PAGINA;
  }
  var colator = window.Intl && Intl.Collator ? new Intl.Collator('es', { numeric: true, sensitivity: 'base' }) : null;
  var normalizar = function (s) {
    return String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
  };

  // ── Valor de orden de una celda ─────────────────────────────────────────
  function valor(td) {
    if (!td) return null;
    var t = td.hasAttribute('data-orden') ? td.getAttribute('data-orden') : td.textContent;
    t = String(t).replace(/\s+/g, ' ').trim();
    if (t === '' || t === '—' || t === '-' || t === '–') return null;
    if (/^hoy$/i.test(t)) return 0;

    var m = t.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2}))?/);           // dd/mm/aaaa [hh:mm]
    if (m) return Date.UTC(+m[3], +m[2] - 1, +m[1], +(m[4] || 0), +(m[5] || 0));
    m = t.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);                     // aaaa-mm-dd
    if (m) return Date.UTC(+m[1], +m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0));
    m = t.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);                                     // hh:mm
    if (m) return (+m[1]) * 3600 + (+m[2]) * 60 + (+(m[3] || 0));

    // Números: "1.234,56 €", "-3 días", "12 %", "40 uds"
    var n = t.replace(/−/g, '-').replace(/\s*(€|eur|%|d[ií]as?|uds?\.?|unidades|h)\s*$/i, '');
    if (/^[+-]?\d{1,3}(\.\d{3})*(,\d+)?$/.test(n) || /^[+-]?\d+(,\d+)?$/.test(n)) {
      return parseFloat(n.replace(/\./g, '').replace(',', '.'));
    }
    if (/^[+-]?\d+\.\d+$/.test(n)) return parseFloat(n);
    return t;                                                                            // texto
  }

  function comparar(a, b) {
    if (a === null && b === null) return 0;
    if (a === null) return 1;                       // vacíos siempre al final
    if (b === null) return -1;
    if (typeof a === 'number' && typeof b === 'number') return a - b;
    a = String(a); b = String(b);
    return colator ? colator.compare(a, b) : a.localeCompare(b);
  }

  // ── Tarjetas automáticas en móvil ───────────────────────────────────────
  var COLUMNA_ANCHA = /cliente|t[ií]tulo|descripci|comentario|direcci|e-?mail|correo|nombre|incidencia|art[ií]culo|motivo|observaci|asunto|progreso/i;
  function tituloColumna(th) {
    var c = th.cloneNode(true);
    c.querySelectorAll('.sa, .th-flecha').forEach(function (f) { f.remove(); });
    return c.textContent.replace(/\s+/g, ' ').trim();
  }
  function prepararMovil(tabla) {
    if (tabla.__crmMovil || !tabla.tHead || !tabla.tHead.rows.length) return;
    tabla.__crmMovil = true;
    if (tabla.closest('[data-tabla-movil="no"]') || tabla.closest('.hidden[class*="md:"], .hidden[class*="lg:"]')) return;
    var ths = Array.prototype.slice.call(tabla.tHead.rows[tabla.tHead.rows.length - 1].cells);
    var titulos = ths.map(tituloColumna);
    tabla.classList.add('crm-table-movil');
    Array.prototype.forEach.call(tabla.rows, function (tr) {
      if (tr.parentNode === tabla.tHead) return;
      var col = 0, pie = tr.parentNode === tabla.tFoot || tr.classList.contains('total-row');
      Array.prototype.forEach.call(tr.cells, function (td) {
        var titulo = titulos[col], texto = td.textContent.trim();
        col += td.colSpan;
        if (td.colSpan > 1) return;
        if (pie && !/\d/.test(texto) || pie && /^total/i.test(texto)) return;   // rótulo «Total»
        if (titulo) td.setAttribute('data-label', titulo);
        if (titulo && COLUMNA_ANCHA.test(titulo)) td.classList.add('celda-ancha');
        if (/^[—–-]?$/.test(texto) && !td.querySelector('input, select, textarea, button, img, svg, [id]')) td.classList.add('celda-vacia');
      });
    });
  }

  // ── Tablas agrupadas (data-agrupada): cada <tbody> es un grupo; su primera fila (.fila-grupo) lleva el
  //    nombre y los totales del grupo. Ordenar una columna ordena las filas dentro de cada grupo y los
  //    grupos entre sí por la misma columna de su fila de grupo (nombre del grupo, subtotal…).
  function mejorarAgrupada(tabla) {
    if (tabla.__crmTabla || !tabla.tHead || !tabla.tHead.rows.length) return;
    tabla.__crmTabla = true;
    var ths = Array.prototype.slice.call(tabla.tHead.rows[tabla.tHead.rows.length - 1].cells);
    var estado = { col: null, asc: true };
    function ordenarPor(filas, i, asc) {
      return filas.map(function (tr, pos) { return { tr: tr, v: valor(tr.cells[i]), pos: pos }; })
        .sort(function (a, b) {
          if (a.v === null || b.v === null) return comparar(a.v, b.v) || a.pos - b.pos;
          return (asc ? comparar(a.v, b.v) : comparar(b.v, a.v)) || a.pos - b.pos;
        }).map(function (o) { return o.tr; });
    }
    function ordenar(i) {
      estado.asc = estado.col === i ? !estado.asc : true;
      estado.col = i;
      var grupos = Array.prototype.slice.call(tabla.tBodies);
      grupos.forEach(function (tb) {
        var filas = Array.prototype.filter.call(tb.rows, function (tr) { return !tr.classList.contains('fila-grupo'); });
        ordenarPor(filas, i, estado.asc).forEach(function (tr) { tb.appendChild(tr); });
      });
      var cabeceras = grupos.map(function (tb) { var c = tb.querySelector('tr.fila-grupo'); c.__tb = tb; return c; });
      var pie = tabla.tFoot || null;
      ordenarPor(cabeceras, i, estado.asc).forEach(function (c) { tabla.insertBefore(c.__tb, pie); });
      ths.forEach(function (th, j) {
        if (!th.classList.contains('th-ordenable')) return;
        th.setAttribute('aria-sort', j === i ? (estado.asc ? 'ascending' : 'descending') : 'none');
        th.querySelector('.th-flecha').textContent = j === i ? (estado.asc ? '▲' : '▼') : '↕';
        th.classList.toggle('th-activa', j === i);
      });
    }
    ths.forEach(function (th, i) {
      var etiqueta = th.textContent.replace(/\s+/g, ' ').trim();
      if (!etiqueta || th.getAttribute('data-orden') === 'no') return;
      th.classList.add('th-ordenable');
      th.setAttribute('tabindex', '0');
      th.setAttribute('role', 'button');
      th.setAttribute('aria-sort', 'none');
      th.title = 'Ordenar por ' + etiqueta.toLowerCase();
      var flecha = document.createElement('span');
      flecha.className = 'th-flecha'; flecha.setAttribute('aria-hidden', 'true'); flecha.textContent = '↕';
      th.appendChild(flecha);
      th.addEventListener('click', function () { ordenar(i); });
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ordenar(i); } });
    });
  }
  // ── Mejora de una tabla ─────────────────────────────────────────────────
  function mejorar(tabla) {
    prepararMovil(tabla);
    if (tabla.hasAttribute('data-agrupada')) { mejorarAgrupada(tabla); return; }
    if (tabla.__crmTabla || tabla.closest('[data-tabla="no"]')) return;
    var thead = tabla.tHead, tbody = tabla.tBodies[0];
    if (!thead || !tbody || !thead.rows.length) return;

    var envoltorio = tabla.closest('.table-wrapper') || tabla;
    var padre = envoltorio.parentElement;
    if (!padre || padre.querySelector('.tab-search')) return;   // ya tiene buscador propio (initCrmTable)
    tabla.__crmTabla = true;

    var filas = Array.prototype.slice.call(tbody.rows);
    var fijas = filas.filter(function (tr) { return tr.querySelector('td[colspan], td[rowspan]'); });
    var datos = filas.filter(function (tr) { return fijas.indexOf(tr) === -1; });
    var filtrable = tabla.hasAttribute('data-filtrable');
    if (datos.length < (filtrable ? 1 : 2)) return;

    // Tarjetas de móvil del mismo listado (mismo orden que las filas)
    var tarjetas = null, tarjetaFija = null, claseTarjetas = 'md:hidden';
    Array.prototype.forEach.call(padre.children, function (el) {
      if (el.tagName !== 'UL' || !/(^|\s)(md|lg):hidden(\s|$)/.test(el.className)) return;
      var fijasMovil = Array.prototype.filter.call(el.children, function (li) { return li.hasAttribute('data-fija'); });
      if (el.children.length - fijasMovil.length === datos.length) {
        tarjetas = el; tarjetaFija = fijasMovil[0] || null; claseTarjetas = /lg:hidden/.test(el.className) ? 'lg:hidden' : 'md:hidden';
      }
    });
    datos.forEach(function (tr, i) { tr.__tarjeta = tarjetas ? tarjetas.children[i] : null; });

    var ths = Array.prototype.slice.call(thead.rows[thead.rows.length - 1].cells);
    var columnas = [];
    ths.forEach(function (th, i) {
      var etiqueta = th.textContent.replace(/\s+/g, ' ').trim();
      var conInputs = datos.slice(0, 3).some(function (tr) { return tr.cells[i] && tr.cells[i].querySelector('input, select, textarea'); });
      if (!etiqueta || th.getAttribute('data-orden') === 'no' || th.colSpan > 1 || conInputs) return;
      columnas.push({ th: th, indice: i, etiqueta: etiqueta });
      th.classList.add('th-ordenable');
      th.setAttribute('tabindex', '0');
      th.setAttribute('role', 'button');
      th.setAttribute('aria-sort', 'none');
      th.title = 'Ordenar por ' + etiqueta.toLowerCase();
      var flecha = document.createElement('span');
      flecha.className = 'th-flecha'; flecha.setAttribute('aria-hidden', 'true'); flecha.textContent = '↕';
      th.appendChild(flecha);
      th.addEventListener('click', function () { ordenar(i); });
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ordenar(i); } });
    });

    var estado = { col: null, asc: true };
    var selectMovil = null;

    function ordenar(i, asc) {
      estado.asc = typeof asc === 'boolean' ? asc : (estado.col === i ? !estado.asc : true);
      estado.col = i;
      var orden = datos.map(function (tr, pos) { return { tr: tr, v: valor(tr.cells[i]), pos: pos }; });
      orden.sort(function (a, b) {
        if (a.v === null || b.v === null) return comparar(a.v, b.v) || a.pos - b.pos;   // vacíos al final siempre
        return (estado.asc ? comparar(a.v, b.v) : comparar(b.v, a.v)) || a.pos - b.pos;
      });
      var fin = fijas[0] || null;
      orden.forEach(function (o) {
        tbody.insertBefore(o.tr, fin);
        if (o.tr.__tarjeta) tarjetas.insertBefore(o.tr.__tarjeta, tarjetaFija);
      });
      ths.forEach(function (th, j) {
        if (!th.classList.contains('th-ordenable')) return;
        th.setAttribute('aria-sort', j === i ? (estado.asc ? 'ascending' : 'descending') : 'none');
        th.querySelector('.th-flecha').textContent = j === i ? (estado.asc ? '▲' : '▼') : '↕';
        th.classList.toggle('th-activa', j === i);
      });
      if (selectMovil) selectMovil.value = i + (estado.asc ? ':a' : ':d');
      pagina = 1; mostrar();
    }

    // ── Filas visibles: las que coinciden con la búsqueda y tocan en esta página ──
    // Tamaño de página: los listados con más de 10 filas se paginan solos, con selector 10 / 20 / 50 / Todos
    // (se recuerda en el navegador). No se paginan: data-paginar="no", tablas con campos de formulario y las
    // que el servidor envía por bloques (data-base / data-hay-mas), que usan su data-paginar fijo.
    var porBloques = tabla.hasAttribute('data-base') || tabla.hasAttribute('data-hay-mas');
    var conCampos = datos.some(function (tr) { return tr.querySelector('input, select, textarea'); });
    var conSelector = !porBloques && !conCampos && tabla.getAttribute('data-paginar') !== 'no' && datos.length > TAM_PAGINA;
    var porPagina = porBloques ? (+tabla.getAttribute('data-paginar') || 0) : conSelector ? tamGuardado() : 0;
    var pagina = 1, buscando = false;
    var base = porPagina ? Math.round((+tabla.getAttribute('data-base') || 0) / porPagina) : 0;
    var hayMas = tabla.hasAttribute('data-hay-mas'), paginas = 1, anterior, siguiente, numero;
    function mostrar() {
      var n = 0, vale = function (tr) { return !tr.__oculta && !tr.__fuera; };
      var orden = porPagina ? Array.prototype.filter.call(tbody.rows, function (tr) { return fijas.indexOf(tr) === -1; }) : datos;
      var total = orden.filter(vale).length;
      paginas = porPagina ? Math.max(1, Math.ceil(total / porPagina)) : 1;
      pagina = Math.max(1, Math.min(pagina, paginas));
      orden.forEach(function (tr) {
        var ok = vale(tr) && (!porPagina || Math.floor(n / porPagina) + 1 === pagina);
        if (vale(tr)) n++;
        tr.style.display = ok ? '' : 'none';
        if (tr.__tarjeta) tr.__tarjeta.style.display = ok ? '' : 'none';
      });
      if (numero) {
        var b = buscando ? 0 : base;      // el buscador solo mira el bloque cargado
        numero.textContent = (b + pagina) + ' / ' + (b + paginas) + (hayMas && !buscando ? '+' : '');
        anterior.disabled = b + pagina <= 1;
        siguiente.disabled = pagina >= paginas && (buscando || !hayMas);
      }
      return total;
    }
    function mover(d) {
      if (pagina + d < 1 || pagina + d > paginas) { tabla.dispatchEvent(new CustomEvent('crm:bloque', { bubbles: true, detail: d })); return; }
      pagina += d; mostrar();
    }

    var vacio = null, cuenta = null, palabras = [];
    function refrescar() {
      pagina = 1;
      var visibles = mostrar(), de = datos.filter(function (tr) { return !tr.__fuera; }).length;
      if (cuenta) cuenta.textContent = palabras.length ? visibles + ' de ' + de : '';
      if (vacio) vacio.classList.toggle('hidden', visibles > 0);
    }
    if (filtrable) tabla.addEventListener('crm:filtrar', refrescar);

    // ── Barra: buscador + ordenar (móvil) ──
    var conBuscador = datos.length >= MIN_FILAS_BUSCADOR && !tabla.hasAttribute('data-sin-buscador');
    var ordenMovil = columnas.length && (tarjetas || tabla.classList.contains('crm-table-movil'));
    var conPaginas = conSelector || porPagina > 0 && (datos.length > porPagina || base > 0 || hayMas);
    if (conBuscador || filtrable) {
      vacio = document.createElement('div');
      vacio.className = 'hidden px-4 py-8 text-center text-sm text-slate-500';
      vacio.textContent = filtrable ? 'Ningún resultado con estos filtros.' : 'Ningún resultado coincide con la búsqueda.';
      padre.insertBefore(vacio, tarjetas && tarjetas.compareDocumentPosition(envoltorio) & Node.DOCUMENT_POSITION_FOLLOWING ? tarjetas : envoltorio);
    }
    if (!conBuscador && !ordenMovil && !conPaginas) { if (filtrable) refrescar(); return; }

    var barra = document.createElement('div');
    barra.className = 'crm-tabla-barra flex flex-wrap items-center gap-2 px-4 pt-3';
    cuenta = document.createElement('span');
    cuenta.className = 'text-xs text-slate-500 whitespace-nowrap';
    cuenta.setAttribute('aria-live', 'polite');

    if (conBuscador) {
      var caja = document.createElement('div');
      caja.className = 'relative min-w-0 flex-1 basis-56';
      caja.innerHTML = '<svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>';
      var input = document.createElement('input');
      input.type = 'search';
      input.className = 'form-input !pl-9';
      input.placeholder = 'Buscar en el listado…';
      input.setAttribute('aria-label', 'Buscar en el listado');
      input.setAttribute('enterkeyhint', 'search');
      caja.appendChild(input);
      barra.appendChild(caja);

      datos.forEach(function (tr) { tr.__texto = normalizar(tr.textContent + ' ' + (tr.__tarjeta ? tr.__tarjeta.textContent : '')); });

      var espera;
      input.addEventListener('input', function () {
        clearTimeout(espera);
        espera = setTimeout(function () {
          palabras = normalizar(input.value).split(' ').filter(Boolean);
          datos.forEach(function (tr) {
            tr.__oculta = !palabras.every(function (p) { return tr.__texto.indexOf(p) !== -1; });
          });
          buscando = palabras.length > 0;
          refrescar();
        }, 120);
      });
    }

    if (ordenMovil) {
      selectMovil = document.createElement('select');
      selectMovil.className = 'form-select w-full sm:w-auto ' + claseTarjetas;
      selectMovil.setAttribute('aria-label', 'Ordenar el listado');
      var html = '<option value="">Ordenar por…</option>';
      columnas.forEach(function (c) {
        html += '<option value="' + c.indice + ':a">' + c.etiqueta + ' ↑</option><option value="' + c.indice + ':d">' + c.etiqueta + ' ↓</option>';
      });
      selectMovil.innerHTML = html;
      selectMovil.addEventListener('change', function () {
        if (!this.value) return;
        var p = this.value.split(':');
        ordenar(+p[0], p[1] === 'a');
      });
      barra.appendChild(selectMovil);
    }
    barra.appendChild(cuenta);
    if (conPaginas) {
      var zona = document.createElement('div');
      zona.className = 'ml-auto flex shrink-0 items-center gap-2';
      var boton = function (texto, etiqueta, d) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'btn btn-sm btn-secondary'; b.textContent = texto;
        b.setAttribute('aria-label', etiqueta);
        b.addEventListener('click', function () { mover(d); });
        return b;
      };
      anterior = boton('‹ Ant.', 'Página anterior', -1);
      siguiente = boton('Sig. ›', 'Página siguiente', 1);
      numero = document.createElement('span');
      numero.className = 'min-w-[3.5rem] text-center text-xs font-medium text-slate-500';
      numero.setAttribute('aria-live', 'polite');
      zona.appendChild(anterior); zona.appendChild(numero); zona.appendChild(siguiente);
      if (conSelector) {
        var tam = document.createElement('select');
        tam.className = 'form-select !w-auto !py-1 !pl-2 !pr-7 !text-xs';
        tam.setAttribute('aria-label', 'Filas por página');
        TAMANOS.forEach(function (t) { var o = document.createElement('option'); o.value = t; o.textContent = t ? t + ' por pág.' : 'Todos'; tam.appendChild(o); });
        tam.value = porPagina;
        var botones = function () { [anterior, numero, siguiente].forEach(function (el) { el.classList.toggle('hidden', !porPagina); }); };
        tam.addEventListener('change', function () {
          porPagina = +this.value; pagina = 1; botones(); mostrar();
          try { localStorage.setItem('crm:porPagina', porPagina); } catch (e) {}
        });
        zona.insertBefore(tam, anterior);
        botones();
      }
      barra.appendChild(zona);
    }
    if (porPagina) {
      if (tabla.hasAttribute('data-desde-final')) pagina = Infinity;
      mostrar();
    }
    if (filtrable) refrescar();

    var primero = tarjetas && (tarjetas.compareDocumentPosition(envoltorio) & Node.DOCUMENT_POSITION_FOLLOWING) ? tarjetas : envoltorio;
    padre.insertBefore(barra, primero);
  }

  function mejorarTodo(raiz) {
    (raiz || document).querySelectorAll('table.crm-table').forEach(mejorar);
  }

  // Tablas ya presentes y las que lleguen por AJAX
  var pendiente = null;
  function programar() { if (pendiente) return; pendiente = setTimeout(function () { pendiente = null; mejorarTodo(); }, 30); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { mejorarTodo(); });
  else mejorarTodo();
  if (window.MutationObserver) {
    new MutationObserver(function (cambios) {
      for (var i = 0; i < cambios.length; i++) if (cambios[i].addedNodes.length) {
        document.querySelectorAll('table.crm-table').forEach(prepararMovil);   // ya, para que no se vea el salto
        programar(); return;
      }
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  window.CRM = window.CRM || {};
  window.CRM.tablas = mejorarTodo;
  window.CRM.tablaMovil = prepararMovil;
})();
