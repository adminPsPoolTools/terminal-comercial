---
name: diseno-responsive
description: Reglas y patrones de diseño responsive del CRM Comercial Ps-pool (Laravel + Blade + Tailwind CDN + public/css/app.css), y cómo comprobarlo con capturas reales a 360/375 px (móvil), 820 px (tablet) y 1440 px (escritorio). Úsala SIEMPRE antes de crear o modificar cualquier vista Blade (resources/views/**), tabla, listado, formulario de filtros, ficha de detalle o CSS, y antes de dar por terminado un cambio visual.
---

# Diseño responsive — CRM Comercial Ps-pool

Los comerciales usan el terminal sobre todo desde **móvil y tablet**. Una pantalla que
solo se ve bien en escritorio está rota. Ninguna página puede generar scroll horizontal
de la página entera; lo único que puede desplazarse en horizontal es el contenido de un
`.table-wrapper`.

## Puntos de corte (layout en `resources/views/layouts/app.blade.php`)

| Ancho | Layout |
|---|---|
| `< 768px` (móvil) | Sidebar oculta (hamburguesa), contenido a ancho completo, padding 14px |
| `768–1023px` (tablet) | Sidebar en cajón deslizante, contenido a ancho completo |
| `≥ 1024px` (`lg`) | Sidebar fija de 256px (`lg:ml-64`) |

Mide siempre en **360/375 px**, **820 px** y **1440 px**.

## Reglas obligatorias

1. **Tablas siempre dentro de `.table-wrapper`** y **nunca** con `overflow-hidden` en ese mismo
   elemento ni en uno intermedio. Tailwind CDN se inyecta *después* de `app.css`, así que
   `overflow-hidden` anula el scroll y la tabla queda recortada sin poder verse
   (este fue el fallo de la Agenda). Correcto: `<div class="table-wrapper rounded-xl">`.
2. **Listados con más de 4–5 columnas → vista de tarjetas en móvil**: `<ul class="md:hidden">`
   con una tarjeta por fila (título, estado, 2–4 datos clave, enlaces) y la tabla en
   `<div class="hidden md:block table-wrapper">`. Referencia: `resources/views/agenda/list.blade.php`.
3. **Hijos de grid/flex con contenido ancho llevan `min-w-0`** (ya global para `.crm-card` y
   `.grid > *` en `app.css`). Sin eso, la tarjeta se estira al ancho de la tabla y desborda.
4. **Rejillas que empiezan en una columna**: `grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3`.
   Nunca `grid-cols-2/3` sin prefijo.
5. **Filtros**: contenedor `flex flex-wrap gap-3 items-end`; cada grupo
   `filter-group w-full sm:w-auto`. Los `style="min-width:…"` no pasan de ~160px.
   **Todo panel de filtros va en `<x-filtros>`**: en móvil y tablet (< 1024 px) queda plegado tras
   un botón «Filtros» y se cierra solo al buscar (botón con `data-filtros-buscar`). Las acciones
   principales (Nuevo cliente, Nuevo gasto…) van **fuera** del panel en móvil/tablet (`lg:hidden`)
   para que no queden escondidas. Solo un buscador de un campo puede ir sin plegar (`:plegable="false"`).
6. **Fechas**: `<input type="date">` (calendario nativo, envía `aaaa-mm-dd`, el controlador lo
   normaliza con `fechaApi()`), nunca texto libre `dd/mm/aaaa`.
7. **Texto largo**: en tarjetas, `break-words` + `min-w-0`. En celdas de tabla, ancho máximo
   con elipsis y `title` con el texto completo. No uses `truncate` dentro de un `flex` sin `min-w-0`.
8. **Zonas táctiles ≥ 40px** de alto en botones y filas clicables en móvil. Si toda la tarjeta
   es enlace (`after:absolute after:inset-0`), los enlaces secundarios llevan `relative z-10`.
9. **Nada de anchos fijos en px** en contenedores (`width:900px`, `w-[700px]`…). Usa `max-w-*`,
   `w-full` y porcentajes.
10. **Cabeceras de ficha**: `flex items-start gap-4` con el título en `flex-1 min-w-0` y el
    botón «Volver» con `shrink-0`.
11. **Estados de carga y error** en cada listado AJAX: spinner mientras carga y `.fail()` con
    mensaje (nunca dejar el spinner girando para siempre).
12. **iPhone: campos a 16px o más.** Safari de iOS amplía la página al tocar un campo con letra menor
    y la deja ampliada (todo se sale). `app.css` ya fuerza 16px en móvil/tablet: no lo anules.
13. **Modales**: panel con `max-h-full overflow-y-auto`, alto ajustado a `visualViewport` (el teclado de
    iOS no encoge la ventana) y sin `focus()` automático en táctil. Referencia: `rrhh/index`.
14. **Tablas sin tarjetas propias**: `tablas.js` las pinta solas como tarjetas en móvil
    (`crm-table-movil` + `data-label`). Para dejarlas con scroll: `data-tabla-movil="no"`.

## Marca PS Pool (sacada de www.ps-pool.com)

| Token Tailwind | Hex | Uso |
|---|---|---|
| `marca-900` / `bg-sidebar` | `#042C5A` | marino corporativo: menú lateral, login, hover del botón principal |
| `marca-700` | `#00588E` | azul corporativo: botón principal, enlaces, elemento activo |
| `marca-500` | `#1C9FD4` | celeste corporativo: foco de campos, acentos, degradados |
| `marca-50/100/200` | — | fondos suaves (hover de filas, zonas de subida) |

- Paleta completa en `tailwind.config.js` (`marca-50` … `marca-950`). En `public/css/app.css`
  las clases propias (`.btn-primary`, `.form-input:focus`, `.nav-link.active`…) ya usan estos hex.
- **Prohibido** en vistas: `blue-*`, `indigo-*`, `violet-*`, `sky-*` y hex sueltos. Texto y
  neutros en `slate-*`; verde/amarillo/rojo solo para estados (`<x-estado>`).
- Logos en `public/img/marca/`, siempre con `<x-logo>`: `variante="color"` sobre fondo claro,
  `variante="blanco"` sobre marino, `variante="isotipo"` (solo la esfera) en huecos pequeños.
  Favicon y `theme-color` ya están en los layouts.
- Fuentes: Outfit (`font-head`, títulos) y DM Sans (`font-body`, texto).

## Componentes Blade (`resources/views/components/`)

| Componente | Para qué |
|---|---|
| `<x-filtros id="…">` | Panel de filtros; en móvil y tablet (< 1024 px) plegado tras «Filtros». Botón de buscar con `data-filtros-buscar` → se pliega solo al buscar. `:plegable="false"` si hay ≤3 filtros |
| `<x-filtro label="…" for="…" [ancho="flex"]>` | Un campo del panel (ancho completo en móvil) |
| `<x-cargando />` · `CRM.cargando()` en JS | Spinner de listado AJAX |
| `<x-vacio>texto</x-vacio>` | Listado sin resultados |
| `<x-estado :texto="…" [color="…"]>` | Insignia con color deducido del texto (pendiente, realizado, cerrado…) |
| `<x-cabecera-ficha titulo subtitulo volver>` | Cabecera de ficha con título largo y botón Volver |
| `CRM.autoFiltros(idPanel, buscar)` · `CRM.listado(destino, url, datos, error)` | Filtros que se aplican solos y carga AJAX que descarta las peticiones antiguas. Ejemplo: `expedientes/index` |
| `<select data-buscable>` | Selector con buscador dentro de la lista (`public/js/selector.js`), para listas largas |
| `<x-logo variante="…">` | Logo corporativo |

**Ordenar y buscar en tablas** (`public/js/tablas.js`, cargado en el layout): toda
`<table class="crm-table">` con `<thead>` gana automáticamente cabeceras ordenables (fechas,
horas, importes, días, texto) y, con 5 filas o más, un buscador rápido encima que filtra también
las tarjetas de móvil del mismo listado (`<ul class="md:hidden">` con una `<li>` por fila y en el
mismo orden). En móvil añade «Ordenar por…». No hace falta código por pantalla. Para excluir:
`data-tabla="no"`; columna no ordenable: `<th data-orden="no">`; valor de orden explícito:
`<td data-orden="…">`. Las filas con `colspan` (totales) quedan fijas al final.

Pantallas de referencia: `expedientes/index` + `list` (listado), `gastos/index` + `list`
(listado con acción principal y totales), `gastos/ficha` (formulario móvil con foto).

Cuidado con Blade: un `{{-- --}}` dentro de otro comentario lo cierra antes de tiempo, y un
`<x-algo>` dentro de `<script>`, aunque sea en un comentario JS, se compila como componente.

## Rendimiento

- **Tailwind va compilado**, no por CDN: `public/css/tailwind.css` (unos 20 KB). Tras añadir o
  cambiar clases en vistas o controladores: **`npm run css`** (o `npm run css:watch` mientras se
  trabaja). El CSS compilado se sube a git, porque el servidor no ejecuta Node. Las clases
  generadas dinámicamente (`'bg-' . $color . '-100'`) no se compilan: escríbelas enteras.
- Orden en el `<head>`: `app.css` y después `tailwind.css` (las utilidades ganan, como con el CDN).
- Nada de librerías nuevas ni CDN de JS/CSS. Solo jQuery, que ya está.
- Imágenes con `width`/`height`, `loading="lazy"` y tamaño razonable (logos ≤ 30 KB).
- Listados con filtro por defecto acotado (mes en curso, último mes…) para no cargar todo el histórico.

## Antipatrones (búscalos antes de terminar)

```
table-wrapper[^"]*overflow-hidden     → rompe el scroll de la tabla
grid-cols-[2-9](?![^"]*\b(sm|md|lg):) → rejilla sin versión móvil
style="[^"]*width:\s*\d{3,}px         → ancho fijo
type="text"[^>]*dd/mm                 → fecha como texto
<table(?![^>]*crm-table)              → tabla fuera del sistema de estilos
-(blue|indigo|violet|sky)-[0-9]       → color fuera de la marca (usa marca-*)
cdn.tailwindcss.com                   → Tailwind por CDN (lento): usa el compilado
```

```bash
grep -rnE 'table-wrapper[^"]*overflow-hidden|style="[^"]*[^-]width:\s*[0-9]{3,}px' resources/views
```

## Cómo comprobarlo (obligatorio en cambios visuales)

No basta con leer el código: hay que **ver** la pantalla. Los scripts de `scripts/` renderizan
la página con una API simulada (no hace falta conexión con la API real) y hacen capturas con
Chrome headless.

```bash
bash .claude/skills/diseno-responsive/scripts/capturas.sh <uri-pagina> [<uri-listado-ajax> <id-contenedor>]
# Ejemplos
bash .claude/skills/diseno-responsive/scripts/capturas.sh /agenda /agenda/list div-agenda
bash .claude/skills/diseno-responsive/scripts/capturas.sh /agenda/2600370
```

Genera en `storage/app/capturas-responsive/` (fuera de git) `movil-375.png`, `tablet-820.png`
y `escritorio-1440.png`, y muestra un diagnóstico de desbordamiento por ancho. Abre las tres
imágenes con la herramienta Read y revísalas. La salida correcta es
`scroll == client` en los tres anchos. Si sale algún elemento con `right=` mayor que el ancho,
desborda; elementos dentro de `.table-wrapper` son normales en tablet si la página no desborda.

Notas:
- Chrome headless no baja de 500 px de ventana: el móvil se mide dentro de un `iframe` de 375 px
  (lo hace el script). Una captura directa a 390 px sale «recortada» aunque la página esté bien.
- En Git Bash, las rutas que empiezan por `/` se convierten en rutas de Windows: el script ya
  usa `MSYS_NO_PATHCONV=1`.
- La API simulada devuelve filas genéricas: sirve para el layout, no para validar datos.
