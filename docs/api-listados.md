# API: listados

## obtenerVentasSeccionesDetalle

Igual que `obtenerVentasSecciones`, pero añade el grupo, la familia y las unidades de cada artículo, para que
el terminal pueda agrupar «Artículos por sección» por sección, grupo o familia
(`ListadosController::LISTADOS['ventas-secciones']`, vista `listados/secciones`).
Mientras la API no la tenga, el terminal usa `obtenerVentasSecciones` y solo agrupa por sección.

Ruta (`pspool_api.php`, con las demás de `ListadosController`):

```php
Route::get('obtenerVentasSeccionesDetalle', [ListadosController::class, 'obtenerVentasSeccionesDetalle']);
```

Función (`app/Http/Controllers/PSPOOL/ListadosController.php`, debajo de `obtenerVentasSecciones`):

```php
    public function obtenerVentasSeccionesDetalle(Request $request)
    {
        $sql = "SELECT SECCIONES.CODIGO AS SECCION,
                    SECCIONES.DESCRIPCION AS DESCRIPCION_SECCION,
                    ARTICULOS.GRUPO,
                    GRUPOS.DESCRIPCION AS DESCRIPCION_GRUPO,
                    ARTICULOS.FAMILIA,
                    FAMILIAS.DESCRIPCION AS DESCRIPCION_FAMILIA,
                    ARTICULOS.CODIGO AS ARTICULO,
                    ARTICULOS.DESCRIPCION AS DESCRIPCION_ARTICULO,
                    SUM(HVENTASARTICULO.CANTIDAD) AS TCANTIDAD,
                    SUM(HVENTASARTICULO.IMPORTEBASEVENTA) AS TIMPORTEBASE
                FROM HVENTASARTICULO
                LEFT JOIN CLIENTES ON HVENTASARTICULO.CLIENTE = CLIENTES.CODIGO
                LEFT JOIN ARTICULOS ON HVENTASARTICULO.ARTICULO = ARTICULOS.CODIGO
                LEFT JOIN SECCIONES ON SECCIONES.CODIGO = ARTICULOS.SECCION
                LEFT JOIN GRUPOS ON GRUPOS.CODIGO = ARTICULOS.GRUPO
                LEFT JOIN FAMILIAS ON FAMILIAS.CODIGO = ARTICULOS.FAMILIA
                WHERE HVENTASARTICULO.FECHA BETWEEN :fecha_desde AND :fecha_hasta
                  AND ((CLIENTES.VENDEDOR = :comercial) OR (:comercial1 = 1))
                GROUP BY SECCIONES.CODIGO, SECCIONES.DESCRIPCION, ARTICULOS.GRUPO, GRUPOS.DESCRIPCION,
                    ARTICULOS.FAMILIA, FAMILIAS.DESCRIPCION, ARTICULOS.CODIGO, ARTICULOS.DESCRIPCION
                ORDER BY SECCIONES.CODIGO, ARTICULOS.DESCRIPCION";

        $res = DB::select($sql, [
            'fecha_desde' => $request->fecha_desde,
            'fecha_hasta' => $request->fecha_hasta,
            'comercial'   => $request->comercial,
            'comercial1'  => $request->comercial,
        ]);

        return response()->json(UtilsHelper::utf8ize($res));
    }
```

Mantiene la condición de `obtenerVentasSecciones`: el comercial 1 ve las ventas de todos.

Sin comprobar contra la base real: que la tabla de familias se llame `FAMILIAS` con `CODIGO` y `DESCRIPCION`,
y que `GRUPOS.CODIGO` sea del mismo tipo que `ARTICULOS.GRUPO`. Si da un error de SQL, el terminal sigue
funcionando con `obtenerVentasSecciones` (solo por sección).
