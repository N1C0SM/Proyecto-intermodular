# API REST de VulnFollowUp

Base local: `http://localhost:4000/api`
Formato: JSON UTF-8. La importación usa `multipart/form-data`.

## 1. Autenticación y roles

La API usa un token firmado con HMAC-SHA256 (formato `payload.firma`, equivalente ligero a JWT) y caducidad de 8 horas. Se envía en la cabecera:

```http
Authorization: Bearer <token>
```

| Rol | Permisos |
| --- | --- |
| `ADMIN` | Todo: usuarios, configuración, borrado, proveedores, informes |
| `ANALYST` | Activos y vulnerabilidades (alta/edición/estado/comentarios), importación, informes |
| `VIEWER` | Solo lectura |

### POST `/auth/login`

```json
{ "email": "admin@vulnfollowup.com", "password": "admin123" }
```

También acepta acceso rápido por rol (solo demo): `{ "role": "ADMIN" }`.

**200**

```json
{
  "user": { "id": 1, "name": "Nicolás San Marcos", "role": "ADMIN", "active": true },
  "token": "eyJzdWIiOjEsInJvbGUiOiJBRE1JTiJ9.firma"
}
```

**401** credenciales incorrectas o usuario inactivo.

### GET `/auth/me` · POST `/auth/logout`

Devuelven el usuario de la sesión / registran el cierre en auditoría.

## 2. Errores

```json
{ "error": "Mensaje legible", "errors": ["Detalle 1", "Detalle 2"] }
```

| Código | Uso |
| --- | --- |
| 400 | Validación de datos |
| 401 | Token ausente, inválido o caducado |
| 403 | Rol sin permisos |
| 404 | Recurso inexistente |
| 409 | Conflicto de versión o identificador duplicado |
| 500 | Error interno (sin trazas al cliente) |

## 3. Estado del servicio

### GET `/health` (público)

```json
{ "status": "ok", "service": "vulnfollowup-api", "version": "1.0.0", "timestamp": "2026-12-09 10:00:00" }
```

## 4. Dashboard

### GET `/dashboard` · GET `/dashboard/summary`

Ambos devuelven el mismo resumen:

```json
{
  "totals": { "vulnerabilities": 24, "assets": 8, "users": 8, "providers": 5, "critical": 3, "open": 13 },
  "bySeverity": [{ "name": "CRITICA", "value": 3 }],
  "byStatus": [{ "name": "ABIERTA", "value": 8 }],
  "byAssetType": [{ "name": "API", "value": 2 }],
  "recentVulnerabilities": [],
  "recentAssets": [],
  "providerSummary": { "total": 5, "critical": 2, "overdue": 1 }
}
```

## 5. Activos

| Método | Ruta | Rol | Descripción |
| --- | --- | --- | --- |
| GET | `/assets?search=&type=&status=` | Todos | Lista con `vulnerabilityCount` |
| POST | `/assets` | ADMIN, ANALYST | Alta |
| PUT | `/assets/:id` | ADMIN, ANALYST | Edición |
| DELETE | `/assets/:id` | ADMIN | Baja y desvinculación |

```json
{ "name": "API de pagos", "type": "API", "owner": "Nicolás San Marcos", "environment": "Producción", "status": "ACTIVO" }
```

## 6. Vulnerabilidades

| Método | Ruta | Rol | Descripción |
| --- | --- | --- | --- |
| GET | `/vulnerabilities` | Todos | Lista filtrada |
| GET | `/vulnerabilities/:id` | Todos | Detalle con activos y comentarios |
| POST | `/vulnerabilities` | ADMIN, ANALYST | Alta |
| PUT | `/vulnerabilities/:id` | ADMIN, ANALYST | Edición completa |
| PATCH | `/vulnerabilities/:id/status` | ADMIN, ANALYST | Remediación |
| POST | `/vulnerabilities/:id/assessment` | ADMIN, ANALYST | Valoración CVSS |
| POST | `/vulnerabilities/:id/comments` | ADMIN, ANALYST | Comentario |
| DELETE | `/vulnerabilities/:id` | ADMIN | Baja |

### Filtros de `GET /vulnerabilities`

`search`, `severity`, `status`, `assetId`, `owner`, `minScore`, `maxScore`, `sort` (`score_desc`, `score_asc`, `date_desc`, `date_asc`, `id_desc`).

```http
GET /api/vulnerabilities?severity=CRITICA&status=ABIERTA&assetId=1&minScore=7&sort=score_desc
```

### POST `/vulnerabilities`

```json
{
  "identifier": "CVE-2026-2001",
  "title": "Inyección SQL en el portal",
  "description": "Los filtros no sanitizan la entrada.",
  "type": "Inyección SQL",
  "source": "NVD",
  "published_date": "2026-07-01",
  "cvss_version": "3.1",
  "vector": "CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H",
  "score": 9.8,
  "severity": "CRITICA",
  "status": "ABIERTA",
  "owner": "Carlos Rodríguez",
  "due_date": "2026-08-01",
  "assetIds": [1, 2],
  "version": 1
}
```

La severidad se deriva de la puntuación. Si se envía, debe coincidir.

### PATCH `/vulnerabilities/:id/status`

```json
{
  "status": "PENDIENTE_DE_REMEDIACION",
  "owner": "Carlos Rodríguez",
  "dueDate": "2026-08-15",
  "evidence": "Ticket QA-123",
  "version": 2
}
```

Si `version` no coincide con la actual, responde **409** con `current` para recargar.

### POST `/vulnerabilities/:id/assessment`

```json
{
  "recordVersion": 3,
  "cvss_version": "4.0",
  "vector": "CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/S:U/C:N/I:H/A:N",
  "score": 8.1
}
```

Valida versión, prefijo del vector, métricas obligatorias, duplicados, rango 0-10 y coherencia con la severidad. Devuelve la vulnerabilidad con `version` incrementada.

### POST `/vulnerabilities/:id/comments`

```json
{ "body": "Comentario de seguimiento" }
```

## 7. Proveedores TIC

| Método | Ruta | Rol | Descripción |
| --- | --- | --- | --- |
| GET | `/providers?search=&criticality=` | Todos | Registro con métricas |
| GET | `/providers/:id/report` | Todos | Informe individual |
| POST | `/providers` | ADMIN | Alta |
| PUT | `/providers/:id` | ADMIN | Edición |
| DELETE | `/providers/:id` | ADMIN | Baja |

```json
{
  "name": "CloudNova Iberia",
  "service": "Infraestructura cloud",
  "criticality": "CRITICAL",
  "contract_reference": "CT-2026-011",
  "review_date": "2026-09-15",
  "contact_name": "Sara Molina",
  "contact_email": "sara@cloudnova.example",
  "status": "ACTIVE",
  "assetIds": [1, 2, 3, 6]
}
```

`GET /providers/:id/report` añade `atRisk` y `pendingVulnerabilities` ordenadas por puntuación. La regla de negocio marca en riesgo si el proveedor es `CRITICAL` y tiene pendientes críticas, o si la revisión está vencida.

## 8. Importación JSON

### POST `/import` (multipart)

Campo: `json_file` (`.json`, máximo 5 MB). Acepta un array o `{ "vulnerabilities": [...] }`.

```bash
curl -X POST http://localhost:4000/api/import \
  -H "Authorization: Bearer $TOKEN" \
  -F "json_file=@public/ejemplo-importacion.json"
```

**200**

```json
{ "imported": 20, "errors": [] }
```

**400** si algún registro falla: no se guarda ninguno (rollback completo). La respuesta incluye `errors` con el número de registro y el motivo.

## 9. Usuarios y configuración

| Método | Ruta | Rol | Descripción |
| --- | --- | --- | --- |
| GET | `/users` | Todos | Lista sin contraseñas |
| POST | `/users` | ADMIN | Alta (password obligatoria) |
| PUT | `/users/:id` | ADMIN | Edición; password vacía = mantener |
| DELETE | `/users/:id` | ADMIN | Baja (protege al último ADMIN) |
| GET | `/settings` | Todos | Configuración |
| PUT | `/settings` | ADMIN | Organización, zona horaria, formato y paginación |

## 10. Auditoría e informes

### GET `/audit?search=&entity_type=&action=`

Devuelve `logs`, `total`, `entityTypes` y `actions`.

### GET `/reports/vulnerabilities?format=csv|json`

CSV o JSON de vulnerabilidades abiertas/pendientes. `status` permite filtrar uno concreto.

### GET `/reports/providers`

Informe agregado de todos los proveedores con `atRisk`, `pendingCount` y `pendingVulnerabilities`.

### POST `/reports/generate`

Genera un informe mediante un **proceso hijo** (`server/reports-worker.js`):

```json
{ "format": "html" }
```

**200**

```json
{
  "ok": true,
  "format": "html",
  "file": "informe-html-1796817397314.html",
  "downloadUrl": "/api/reports/generated/informe-html-1796817397314.html",
  "count": 13,
  "bytes": 4892,
  "durationMs": 420,
  "log": "{\"format\":\"html\",\"count\":13,...}"
}
```

### GET `/reports/generated/:file`

Descarga el informe generado. Requiere autenticación y valida el nombre del fichero.

## 11. Concurrencia

Cada vulnerabilidad tiene un campo `version`. Las operaciones de escritura (`PUT`, `PATCH /status`, `POST /assessment`) aceptan la versión esperada y actualizan con:

```sql
UPDATE vulnerabilities SET ..., version = version + 1
WHERE id = ? AND version = ?
```

Si `changes === 0` o la versión enviada no coincide, se responde **409** con el estado actual. Esto evita la pérdida de actualizaciones sin bloquear la base de datos.

## 12. Ejemplo de cliente

```js
const token = localStorage.getItem('vulnfollowup.token');
const response = await fetch('/api/vulnerabilities?severity=CRITICA', {
  headers: { Authorization: `Bearer ${token}` },
});
const { vulnerabilities } = await response.json();
```
