# Gastos tarda mucho: cambio necesario en la API (ApiGesplanet_TC)

**Síntoma:** el listado de gastos del terminal tarda mucho en cargar, más cuantos más gastos haya en el periodo.

**Causa:** `GastosController::buscarGastos` llama, por cada gasto, a
`UtilsHelper::obtenerListaArchivosCarpeta('gastos/' . $gasto->CODIGO)` solo para saber si tiene
archivos. Esa función revisa la antigüedad de las carpetas de `storage`, borra las viejas y **copia
todos los archivos del gasto desde la carpeta compartida de red**.

**Solución:** mirar si la carpeta tiene archivos, sin copiarlos. Las fotos se siguen copiando al
abrir la ficha del gasto (`obtenerDetalle`), que no cambia.

## 1. `UtilsHelper`: método nuevo (debajo de `copiarArchivos`)

```php
/** ¿Hay archivos en esa carpeta de la carpeta compartida? Solo mira: no copia nada. */
public static function tieneArchivosCarpeta($ruta)
{
    $dir = Config::directorioImagenes() . $ruta;
    if (!is_dir($dir)) return false;

    foreach (new \FilesystemIterator($dir, \FilesystemIterator::SKIP_DOTS) as $archivo) {
        return true;   // con el primero basta
    }
    return false;
}
```

## 2. `GastosController::buscarGastos`: cambiar el bucle final

```php
// Antes
foreach ($res as $gasto) {
    $listaArchivos = UtilsHelper::obtenerListaArchivosCarpeta('gastos/' . $gasto->CODIGO);
    $gasto->tieneArchivos = (count($listaArchivos) > 0);
}

// Después
foreach ($res as $gasto) {
    $gasto->tieneArchivos = UtilsHelper::tieneArchivosCarpeta('gastos/' . $gasto->CODIGO);
}
```

## 3. Opcional: quitar `TOTAL_IMPORTE`

La consulta suma todos los gastos del periodo en una subconsulta (`TOTAL_IMPORTE`). El terminal no la
usa; antes de quitarla, comprobar que no la use la web antigua.
