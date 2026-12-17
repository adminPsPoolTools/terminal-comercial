# Artículos: el precio sale tarde. Cambio necesario en la API (ApiGesplanet_TC)

**Síntoma:** al buscar artículos salen código, descripción y foto, y el precio aparece más tarde.

**Causa:** `buscarArticulos` no devuelve el precio. El terminal lo pide artículo por artículo a
`obtenerDetalleArticulo`, que en cada llamada ejecuta `UtilsHelper::obtenerListaArchivosCarpeta('articulos')`:
sincroniza desde la carpeta de red todas las fotos de artículos, solo para buscar una.

**Solución:** devolver el precio en la propia búsqueda. Es el mismo que da `obtenerDetalleArticulo`
(`PROYECTO.PVP` del proyecto 1) y la tabla `PROYECTO` ya está en la consulta.

En `ArticulosController::buscarArticulos` (carpeta `PSPOOL`) cambian dos líneas:

```php
// Antes
$sql = "SELECT FIRST :resultados SKIP :offset articulos.CODIGO, articulos.DESCRIPCION
// Después
$sql = "SELECT FIRST :resultados SKIP :offset articulos.CODIGO, articulos.DESCRIPCION, PROYECTO.PVP
```

```php
// Antes
$sql .= " GROUP BY 1,2 ORDER BY ARTICULOS.descripcion
// Después
$sql .= " GROUP BY 1,2,3 ORDER BY ARTICULOS.descripcion
```

El terminal ya está preparado: si la búsqueda trae `PVP`, lo muestra directamente; si no, lo pide
artículo por artículo como hasta ahora.
