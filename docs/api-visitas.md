# API: listado de visitas comerciales

La pantalla **Visitas** del terminal necesita este endpoint en `ApiGesplanet_TC`. Sin él muestra
«No se han podido cargar las visitas» con el motivo. Crear visitas no necesita nada nuevo.

En `pspool_api.php`, junto a `obtenerVisitasPorExpediente`:

```php
Route::get('buscarVisitasComerciales', [VisitasController::class, 'buscarVisitasComerciales']);
```

En el mismo `VisitasController` que tiene `obtenerVisitasPorExpediente` (carpeta `PSPOOL`):

```php
    /** Visitas comerciales por comercial que las hizo (0 o vacío = todos) y fechas. */
    public function buscarVisitasComerciales(Request $request)
    {
        $query = "SELECT V.CODIGO, V.FECHA, V.HORA, V.CLIENTE, V.VENDEDOR, V.TIPO, V.MOTIVO,
                V.COMENTARIO, V.COMENTARIO_MOTIVO, V.EXPEDIENTE,
                CLIENTES.DESCRIPCION AS DESCRIPCION_CLIENTE,
                VEN.NOMBRE AS NOMBRE_COMERCIAL
            FROM VISITASCOMERCIALES V
            LEFT JOIN CLIENTES ON CLIENTES.CODIGO = V.CLIENTE
            LEFT JOIN VENDEDORES VEN ON VEN.CODIGO = V.VENDEDOR
            WHERE V.FECHA >= :fecha_desde AND V.FECHA <= :fecha_hasta";

        $bindings = [
            'fecha_desde' => $request->fecha_desde ?: date('Y-m-01'),
            'fecha_hasta' => $request->fecha_hasta ?: '2099-12-31',
        ];

        if (!empty($request->comercial)) {
            $query .= " AND V.VENDEDOR = :comercial";
            $bindings['comercial'] = $request->comercial;
        }

        $query .= " ORDER BY V.FECHA DESC, V.HORA DESC";

        $res = DB::select($query, $bindings);
        return response()->json(UtilsHelper::utf8ize($res));
    }
```

El terminal traduce el tipo (0 Telefónica, 1 Directa, 2 Correo) y el motivo (con
`obtenerMotivosVisitas`), y filtra cliente, tipo y motivo en pantalla.
