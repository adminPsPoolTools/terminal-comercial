# API: temporadas y horarios del cliente

Tablas: `CLIENTES_TEMPORADAS` (CLIENTE, LINEA, DESCRIPCION, DESDE_DIA, HASTA_DIA) y
`CLIENTES_HORARIO_TEMPORADA` (CLIENTE, LINEA, DESDE_HORA, HASTA_HORA).

El terminal las usa en `ApiService` (`obtenerHorariosCliente`, `obtenerHorasTemporada`, `guardarTemporada`,
`borrarTemporada`, `grabarHoraTemporada`, `borrarHoraTemporada`) y las guarda al crear o editar el cliente
(`ClientesController::guardarTemporadas`).

## Rutas (`pspool_api.php`)

Pon el mismo controlador que ya tiene la ruta `obtenerHorariosCliente`. Si alguna ruta ya existe con
otro nombre, puedes dejar las dos.

```php
Route::post('crearActualizarHorarioCliente', [ClientesController::class, 'crearActualizarHorario']);
Route::post('borrarHorarioCliente',          [ClientesController::class, 'borrarHorario']);
Route::get('obtenerHorasHorarioCliente',     [ClientesController::class, 'obtenerHorasHorario']);
Route::post('grabarHorasHorarioCliente',     [ClientesController::class, 'grabarHorasHorario']);
Route::post('borrarHorasHorarioCliente',     [ClientesController::class, 'borrarHorasHorario']);
```

## Funciones corregidas

`crearActualizarHorario`: la consulta de la línea nueva usaba `:cliente` con los valores sin nombre
(`[$request->cliente]`), y por eso fallaba al crear una temporada. Ahora además devuelve la línea.

```php
    public function crearActualizarHorario(Request $request)
    {
        // Si no hay línea, es una temporada nueva: la siguiente del cliente
        $linea = $request->linea;
        if (empty($linea)) {
            $res = DB::select("SELECT COALESCE(MAX(LINEA), 0) + 1 AS NUEVA_LINEA FROM CLIENTES_TEMPORADAS WHERE CLIENTE = :cliente",
                ['cliente' => $request->cliente]);
            $linea = $res[0]->NUEVA_LINEA ?? 1;
        }

        $query = "UPDATE OR INSERT INTO CLIENTES_TEMPORADAS
                (CLIENTE, LINEA, DESCRIPCION, DESDE_DIA, HASTA_DIA)
            VALUES
                (:cliente, :linea, :descripcion, :desde, :hasta)
            MATCHING (CLIENTE, LINEA)";

        DB::select($query, [
            'cliente'     => $request->cliente,
            'linea'       => $linea,
            'descripcion' => $request->descripcion,
            'desde'       => $request->desde,
            'hasta'       => $request->hasta,
        ]);

        return response()->json(['msg' => 'Registro modificado', 'linea' => (int) $linea]);
    }
```

`borrarHorario`: borra también las horas de la temporada, para que no queden huérfanas.

```php
    public function borrarHorario(Request $request)
    {
        $bindings = ['cliente' => $request->cliente, 'linea' => $request->linea];
        DB::select("DELETE FROM CLIENTES_HORARIO_TEMPORADA WHERE CLIENTE = :cliente AND LINEA = :linea", $bindings);
        DB::select("DELETE FROM CLIENTES_TEMPORADAS WHERE CLIENTE = :cliente AND LINEA = :linea", $bindings);

        return response()->json(['msg' => 'Registro borrado']);
    }
```

`obtenerHorasHorario`, `grabarHorasHorario` y `borrarHorasHorario` se quedan como están.

## Formatos que envía el terminal

- `desde` / `hasta` de la temporada: fecha `aaaa-mm-dd` (DESDE_DIA, HASTA_DIA).
- `desde` / `hasta` de las horas: `hh:mm`. Para borrar una hora se manda DESDE_HORA tal como lo devolvió la API.
