# API externa del terminal comercial

API para que programas de fuera del terminal (Gesplanet, otras webs…) consulten datos con un
token. Responde en JSON salvo que se pida otro formato.

- **Base:** `https://{servidor-del-terminal}/api/v1/`
- **Token:** obligatorio en cada petición, en una de estas formas (por orden de preferencia):
  - cabecera `X-Api-Token: TOKEN`
  - cabecera `Authorization: Bearer TOKEN`
  - parámetro `?token=TOKEN` (cómodo para pruebas, pero queda en los registros del servidor)
- **Límite:** 60 peticiones por minuto y token. Si se pasa, responde `429`.
- **Tokens:** en el `.env` del servidor, `CRM_API_TOKENS=gesplanet:token1,otro:token2`
  (nombre y token de al menos 24 caracteres; un token por programa para poder retirarlo).
  Generar uno: `php -r "echo bin2hex(random_bytes(24));"`.

## Errores comunes

| HTTP | Cuándo | Cuerpo |
|---|---|---|
| 401 | Falta el token o no es válido | `{"ok": false, "error": "Token no válido."}` |
| 404 | La ruta no existe (o el código del albarán no es numérico) | `{"ok": false, "error": "Ruta de la API no encontrada."}` |
| 429 | Más de 60 peticiones por minuto | — |
| 502 | No se ha podido leer el dato en Gesplanet | `{"ok": false, "error": "…"}` |
| 503 | La API no está configurada en el servidor | `{"ok": false, "error": "…"}` |

---

## Seguimiento de un albarán

```
GET /api/v1/albaranes/{albaran}/seguimiento
```

Agencia, nº de expedición y enlace de seguimiento del albarán. Si es de **Dachser (Azkar)**,
además el estado actual y el historial completo, consultados a la API de Dachser (desde 2026).

| Parámetro | Valores | Qué hace |
|---|---|---|
| `formato` | `json` (defecto), `texto`, `url`, `ir` | Ver abajo |
| `transportista` | `dachser` | Opcional. No lee el albarán en Gesplanet y va directo a Dachser (más rápido si ya sabes que es de Dachser) |

### Formatos

| `formato` | Respuesta |
|---|---|
| `json` | Todos los datos (abajo) |
| `texto` | Una línea `ESTADO\|FECHA\|EXPEDICION\|URL\|AGENCIA`, fácil de partir desde Delphi. ESTADO puede ser el de Dachser (`Entregado`, `En reparto`…), `NO ENCONTRADO`, `VER ENLACE` (Tipsa, TDN: solo enlace) o `SIN SEGUIMIENTO`. Si falla: `ERROR\|mensaje` |
| `url` | Solo el enlace de seguimiento para el cliente (texto). `404` si no hay |
| `ir` | Redirige al enlace de seguimiento (para un botón que abra el navegador) |

### Respuesta JSON (Dachser, envío encontrado)

```json
{
  "ok": true,
  "albaran": "2607001",
  "fecha": "2026-11-28",
  "agencia": "AZKAR",
  "transportista": "dachser",
  "expedicion": "7100123456",
  "encontrado": true,
  "url_seguimiento": "https://…/seguimiento/2607001?expires=…&firma=…",
  "mensaje": null,
  "estado": { "codigo": "Z", "texto": "Entregado", "tipo": "green", "fecha": "02/12/2026 11:40", "notas": "Firmado por J. García" },
  "entregado": true,
  "envio": {
    "fecha_envio": "28/11/2026", "peso": "30 kg", "referencia": "2607001", "sscc": "384000000012345678",
    "remitente":    { "nombre": "PS POOL EQUIPMENT SL", "calle": "…", "poblacion": "03520 POLOP" },
    "destinatario": { "nombre": "…", "calle": "…", "poblacion": "30001 MURCIA" }
  },
  "historial": [
    { "codigo": "Z", "texto": "Entregado",   "tipo": "green",  "fecha": "02/12/2026 11:40", "notas": "Firmado por J. García" },
    { "codigo": "R", "texto": "En reparto",  "tipo": "yellow", "fecha": "02/12/2026 08:05", "notas": "" }
  ]
}
```

- `transportista`: `dachser`, `tipsa`, `tdn` u `otro`.
- `encontrado`: `true`/`false` solo para Dachser; `null` en las demás agencias (solo dan enlace).
- `mensaje`: por qué no hay seguimiento (expedición no generada, envío anterior a 2026,
  agencia sin seguimiento en línea…).
- Estados de Dachser: Z Entregado, R En reparto, E En tránsito, A Salida de plataforma,
  B Incidencia, C Recogido; el resto, con el texto de Dachser.
- Tipsa / TDN: `url_seguimiento` es el enlace de la web de la agencia, igual que en la web antigua.

### Enlace público para el cliente (Dachser)

No pide iniciar sesión ni token. Hay tres formas de entrar:

| URL | Para qué |
|---|---|
| `/dachser/{albaran}` | **Solo con el albarán.** El terminal calcula `expires` (ahora + 30 días) y la `firma` y redirige al enlace firmado. |
| `/seguimiento/{albaran}?expires=…&firma=…` | La página del envío. Se abre solo si la firma es buena y no ha caducado. Es el `url_seguimiento` de la API. |
| `/api_dachser.php?codigo=…&expires=…&firma=…` | Enlaces de la web antigua (también vale solo `?codigo=…`). |

- La `firma` **no la da Dachser**: es `hash_hmac('sha256', "{albaran}|{expires}", CRM_DACHSER_CLAVE_FIRMA)`,
  igual que en la web antigua (`$claveSeguimientoDachser`). Con la misma clave, los enlaces ya enviados
  por la web antigua siguen funcionando, y los nuevos valen en las dos.
- `expires` es la fecha de caducidad en segundos Unix (`CRM_DACHSER_DIAS_ENLACE`, 30 días por defecto).
- A Dachser solo se le manda el albarán y la clave de su API (`CRM_DACHSER_API_KEY`).
- Cambiar el albarán o la fecha en un enlace firmado invalida la firma.
- Las tres rutas están limitadas por IP (`CRM_SEGUIMIENTO_POR_MINUTO`, 20 por minuto), pero ojo:
  `/dachser/{albaran}` deja ver el envío (con la dirección del destinatario) a quien sepa el número de albarán.


### Ejemplos

```bash
curl -H "X-Api-Token: TOKEN" "https://servidor/api/v1/albaranes/2607001/seguimiento"
curl -H "X-Api-Token: TOKEN" "https://servidor/api/v1/albaranes/2607001/seguimiento?formato=texto"
```

**Delphi (Gesplanet)** con `THTTPClient` (System.Net.HttpClient):

```pascal
var
  Cliente: THTTPClient;
  Partes: TArray<string>;
begin
  Cliente := THTTPClient.Create;
  try
    Partes := Cliente.Get('https://servidor/api/v1/albaranes/' + Albaran + '/seguimiento?formato=texto',
      nil, [TNetHeader.Create('X-Api-Token', 'TOKEN')]).ContentAsString(TEncoding.UTF8).Split(['|']);
    // Partes[0] estado · Partes[1] fecha · Partes[2] expedición · Partes[3] enlace · Partes[4] agencia
  finally
    Cliente.Free;
  end;
end;
```

---

## Añadir un endpoint nuevo

1. Ruta en `routes/api.php`, dentro del grupo `v1` (ya lleva el token).
2. Controlador en `app/Http/Controllers/Api/`. Reutiliza los servicios del terminal
   (`ApiService`, …) para devolver los mismos datos que se ven en pantalla.
3. Responde siempre `{"ok": true, …}` o `{"ok": false, "error": "…"}` con el código HTTP adecuado.
4. Documéntalo aquí.
