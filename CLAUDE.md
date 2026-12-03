# CRM Comercial Ps-pool — notas para Claude

Laravel 10 + Blade + Tailwind (CDN) + jQuery. Sin base de datos propia: todos los datos vienen
de la API GesPlanet (`App\Services\ApiService`, base URL en `config/crm.php`).

## Diseño, marca y CSS

- Tailwind va **compilado** en `public/css/tailwind.css` (no CDN). Tras añadir o cambiar
  clases: `npm run css`, y sube el CSS generado (el servidor no ejecuta Node).
- Colores corporativos `marca-*` (azules de www.ps-pool.com) y logos con `<x-logo>`; nada de
  `blue-*`/`indigo-*`. Componentes Blade en `resources/views/components/`.
- Para diseñar o rediseñar pantallas, usa el agente **`disenador-terminal`**.

## Diseño responsive (obligatorio)

Los comerciales usan el terminal sobre todo en **móvil y tablet**. Todo cambio en vistas,
tablas, formularios o CSS debe funcionar a 360/375 px, 820 px y 1440 px.

- Antes de crear o modificar vistas Blade o CSS, carga el skill **`diseno-responsive`**
  (`.claude/skills/diseno-responsive/SKILL.md`) y sigue sus reglas.
- Reglas mínimas: tablas dentro de `.table-wrapper` **sin** `overflow-hidden`; listados de
  más de 4–5 columnas con tarjetas en móvil (`md:hidden`) y tabla desde tablet
  (`hidden md:block`); rejillas que empiezan en `grid-cols-1`; filtros `w-full sm:w-auto`;
  fechas con `<input type="date">`; nada de anchos fijos en px.
- No des por terminado un cambio visual sin capturas:
  `bash .claude/skills/diseno-responsive/scripts/capturas.sh <uri> [<uri-listado> <id-contenedor>]`
  y revisa las imágenes. Para una revisión independiente, usa el agente **`revisor-responsive`**.

## API

- Los nombres de parámetros y campos tienen que coincidir con lo que lee/devuelve cada
  endpoint de la API (`ApiGesplanet_TC`, rutas en `pspool_api.php`); no los supongas.
- Archivos (tickets de gastos, y más adelante solicitudes, expedientes…): el original vive en la
  carpeta compartida de Gesplanet en `{módulo}/{código}/{archivo}`. Se suben con
  `ApiService::subirArchivo("{módulo}/{código}", …)` y se muestran **siempre** por la ruta del
  terminal `/archivos/{módulo}/{código}/{archivo}` (`ApiService::urlArchivo()`,
  `ArchivosController`, que los lee de la API y los guarda en caché). No enlaces a las URLs
  `…/storage/…` de la API ni a `mantenimientos/carpeta` de la web antigua. Para un módulo nuevo:
  añádelo a `ArchivosController::MODULOS` y define quién puede verlo en `autorizar()`.
  Carpetas en uso: `gastos/{código}` y `solicitudes_presupuestos/{código}` (la que lee la API en
  `obtenerSolicitudPresupuestoPorCodigo`).
- Fechas hacia la API siempre con `fechaApi()` (formato `aaaa-mm-dd`), ver
  `app/Http/Controllers/Controller.php`.
