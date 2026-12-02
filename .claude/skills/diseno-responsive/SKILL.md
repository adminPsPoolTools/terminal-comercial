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
   Si hay 4 o más filtros, en móvil van plegados tras un botón «Filtros» que se cierra solo
   al buscar (patrón en `resources/views/agenda/index.blade.php`: `toggleFiltros()`).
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

## Antipatrones (búscalos antes de terminar)

```
table-wrapper[^"]*overflow-hidden     → rompe el scroll de la tabla
grid-cols-[2-9](?![^"]*\b(sm|md|lg):) → rejilla sin versión móvil
style="[^"]*width:\s*\d{3,}px         → ancho fijo
type="text"[^>]*dd/mm                 → fecha como texto
<table(?![^>]*crm-table)              → tabla fuera del sistema de estilos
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
