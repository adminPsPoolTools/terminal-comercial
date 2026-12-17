# API: resumen de solicitudes de presupuesto

La pantalla **Solicitudes** del terminal necesita este endpoint en `ApiGesplanet_TC`. Sin él muestra
«No se han podido cargar las solicitudes».

En `pspool_api.php`:

```php
Route::get('buscarSolicitudesPresupuesto', [PresupuestosController::class, 'buscarSolicitudes']);
```

En `PresupuestosController`:

```php
    /** Solicitudes de presupuesto por comercial que las dio de alta (0 o vacío = todos) y fechas. */
    public function buscarSolicitudes(Request $request)
    {
        $query = "SELECT SP.CODIGO, SP.FECHA, SP.HORA, SP.CLIENTE, SP.COMERCIAL, SP.PROYECTO, SP.PRESUPUESTO,
                CLIENTES.DESCRIPCION AS DESCRIPCION_CLIENTE,
                V.NOMBRE AS NOMBRE_COMERCIAL,
                CS.DESCRIPCION AS DESC_CARACTER,
                CAT.DESCRIPCIONCATEGORIA,
                P.FECHA AS FECHA_PRESUPUESTO,
                P.TITULO AS TITULO_PRESUPUESTO,
                P.ESTADO AS ESTADO_PRESUPUESTO,
                P.BASEIMPONIBLE, P.TOTAL
            FROM SOLICITUD_PRESUPUESTO SP
            LEFT JOIN CLIENTES ON CLIENTES.CODIGO = SP.CLIENTE
            LEFT JOIN VENDEDORES V ON V.CODIGO = SP.COMERCIAL
            LEFT JOIN CARACTER_SOLICITUDES CS ON CS.CODIGO = SP.CARACTER
            LEFT JOIN CATEGORIAS_SOL_PRESUPUESTOS CAT ON CAT.CODIGO = SP.CATEGORIA_SOLICITUD
            LEFT JOIN PRESUPUESTOS P ON P.CODIGO = SP.PRESUPUESTO
            WHERE SP.FECHA >= :fecha_desde AND SP.FECHA <= :fecha_hasta";

        $bindings = [
            'fecha_desde' => $request->fecha_desde ?: date('Y-01-01'),
            'fecha_hasta' => $request->fecha_hasta ?: '2099-12-31',
        ];

        if (!empty($request->comercial)) {
            $query .= " AND SP.COMERCIAL = :comercial";
            $bindings['comercial'] = $request->comercial;
        }

        $query .= " ORDER BY SP.CODIGO DESC";

        $res = DB::select($query, $bindings);
        return response()->json(UtilsHelper::utf8ize($res));
    }
```

No filtra por «con o sin presupuesto»: el terminal recibe todas las del periodo y filtra en pantalla.
