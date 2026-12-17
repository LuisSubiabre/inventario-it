# API de audio (solo lectura)

API JSON para consultar el inventario de audio desde otras apps. Todas las rutas son `GET`. No incluye notas ni datos sensibles.

## Acceso

1. Un administrador entra a **Administración → API** (`/tokens-api`) y crea un token por app.
2. El token completo (`inv_…`) se muestra **una sola vez**: guárdalo en la configuración de la otra app, no en su código fuente.
3. Envíalo en cada petición:

```
Authorization: Bearer inv_xxxxxxxx…
```

También se acepta la cabecera `X-Api-Key: inv_xxxxxxxx…`.

Si un token se filtra, revócalo en la misma página y crea otro. Ahí también se ve el último uso y la IP de cada token.

Úsala solo por **HTTPS** en producción: el token viaja en cada petición.

### Desde un navegador (CORS)

Si la otra app llama a la API desde JavaScript en el navegador, agrega su origen en `includes/config.php`:

```php
'api_cors_origins' => ['https://otra-app.ejemplo.cl'],
```

Así el token queda visible para quien use esa app. Si es posible, llama a la API desde el servidor de la otra app.

## Rutas

| Ruta | Descripción |
|---|---|
| `GET /api/v1` | Información y lista de rutas (no requiere token) |
| `GET /api/v1/audio` | Listado paginado |
| `GET /api/v1/audio/{id}` o `/api/v1/audio/{codigo}` | Detalle con historial de movimientos |
| `GET /api/v1/audio/resumen` | Totales por estado y por categoría |
| `GET /api/v1/categorias` | Categorías de audio con su cantidad de ítems |
| `GET /api/v1/ubicaciones` | Ubicaciones con su cantidad de ítems de audio |

### Filtros de `/api/v1/audio`

| Parámetro | Ejemplo | Descripción |
|---|---|---|
| `q` | `q=shure` | Busca en código, marca, modelo, serie y asignado |
| `estado` | `estado=disponible` | `disponible`, `asignado`, `reparacion` o `baja` |
| `categoria_id` | `categoria_id=7` | Id de `/api/v1/categorias` |
| `ubicacion_id` | `ubicacion_id=2` | Id de `/api/v1/ubicaciones` |
| `actualizado_desde` | `actualizado_desde=2026-12-01` | Solo ítems modificados desde esa fecha (para sincronizar) |
| `pagina` | `pagina=2` | Por defecto 1 |
| `por_pagina` | `por_pagina=100` | Por defecto 50, máximo 200 |

## Ejemplos

```bash
curl -H "Authorization: Bearer $TOKEN" "https://inventario.ejemplo.cl/api/v1/audio?estado=disponible"
```

```json
{
  "data": [
    {
      "id": 2,
      "codigo": "CX-001",
      "marca": "Shure",
      "modelo": "SM58",
      "numero_serie": "ABC123",
      "estado": "disponible",
      "estado_label": "Disponible",
      "asignado_a": null,
      "categoria": { "id": 7, "nombre": "Micrófonos" },
      "ubicacion": { "id": 2, "nombre": "Sala de música" },
      "etiqueta_impresa": true,
      "url_consulta": "https://inventario.ejemplo.cl/i/CX-001",
      "creado": "2026-12-01T10:15:00-03:00",
      "actualizado": "2026-12-10T16:40:12-03:00"
    }
  ],
  "meta": { "total": 1, "pagina": 1, "por_pagina": 50, "paginas": 1 }
}
```

El detalle (`/api/v1/audio/CX-001`) agrega `movimientos`: lista de `{ tipo, tipo_label, detalle, motivo, motivo_label, fecha, creado }`, del más reciente al más antiguo.

```javascript
// Node 18+ / navegador
const res = await fetch('https://inventario.ejemplo.cl/api/v1/audio/CX-001', {
  headers: { Authorization: `Bearer ${process.env.INVENTARIO_TOKEN}` },
});
if (!res.ok) throw new Error((await res.json()).error.mensaje);
const { data } = await res.json();
```

## Errores

Los errores responden con el código HTTP y este cuerpo:

```json
{ "error": { "codigo": 401, "mensaje": "Token inválido o revocado." } }
```

| Código | Cuándo |
|---|---|
| 401 | Falta el token, o es inválido o fue revocado |
| 403 | El token no tiene acceso a ese recurso |
| 404 | Ruta o ítem inexistente |
| 405 | Método distinto de `GET` |
| 422 | Filtro inválido (por ejemplo un `estado` desconocido) |
| 503 | Falta aplicar la migración `018_api_tokens.sql` |
