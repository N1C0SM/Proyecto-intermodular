# Proceso de gestión de proveedores TIC (SGE)

## 1. Contexto DORA

DORA exige a las entidades financieras conocer y controlar sus dependencias de proveedores TIC. VulnFollowUp incorpora un registro que relaciona cada proveedor con los activos que presta y con las vulnerabilidades que afectan a esos activos.

## 2. Proceso BPMN

```mermaid
flowchart TD
  A([Necesidad de proveedor]) --> B[Alta del proveedor]
  B --> C[Clasificación de criticidad]
  C --> D[Vinculación con activos]
  D --> E[Registro de contrato y contacto]
  E --> F[Definición de fecha de revisión]
  F --> G{¿Revisión vencida?}
  G -- Sí --> H[Marcar para revisión]
  G -- No --> I[Operación normal]
  H --> J[Revisión del contrato]
  J --> F
  I --> K{¿Pendientes críticas?}
  K -- Sí --> L[Proveedor en riesgo]
  K -- No --> M[Proveedor conforme]
  L --> N[Informe de vulnerabilidades pendientes]
  M --> N
  N --> O([Comité de riesgos])
```

## 3. Modelo de datos

`providers`:

| Campo | Tipo | Obligatorio | Descripción |
| --- | --- | --- | --- |
| `name` | texto | Sí | Nombre del proveedor |
| `service` | texto | Sí | Servicio TIC prestado |
| `criticality` | enum | Sí | LOW, MEDIUM, HIGH, CRITICAL |
| `contract_reference` | texto | No | Referencia del contrato |
| `review_date` | fecha | No | Próxima revisión |
| `contact_name` | texto | No | Persona de contacto |
| `contact_email` | correo | No | Contacto |
| `status` | enum | Sí | ACTIVE, INACTIVE |
| `assetIds` | N:M | No | Activos vinculados |

## 4. Reglas de negocio

1. **Solo ADMIN** puede crear, editar o borrar proveedores. ANALYST y VIEWER consultan.
2. Un proveedor es **crítico** si su criticidad es `CRITICAL`.
3. Un proveedor está **en riesgo** (`atRisk = true`) si:
   - es crítico y tiene al menos una vulnerabilidad crítica pendiente, o
   - su fecha de revisión es anterior a hoy.
4. El informe por proveedor ordena las vulnerabilidades pendientes por puntuación descendente.
5. Un proveedor inactivo se conserva para trazabilidad, pero no cuenta para las revisiones vencidas del dashboard.

## 5. API

| Método | Ruta | Rol | Uso |
| --- | --- | --- | --- |
| GET | `/api/providers` | Todos | Registro con métricas |
| GET | `/api/providers/:id/report` | Todos | Informe individual |
| POST | `/api/providers` | ADMIN | Alta |
| PUT | `/api/providers/:id` | ADMIN | Edición |
| DELETE | `/api/providers/:id` | ADMIN | Baja |
| GET | `/api/reports/providers` | Todos | Informe agregado |

## 6. Ejemplo

«HostingSur S.L.» presta «API de pagos», tiene criticidad alta y revisión en marzo. La vulnerabilidad `VFU-0012` (CVSS 9,8, Crítica) sigue pendiente de remediación. El informe la muestra en primer lugar y la regla de negocio marca el proveedor como **en riesgo** hasta que pase a resuelta.

Con los datos de la demo, `CloudNova Iberia` y `DataKeep Solutions` aparecen con revisión vencida, y `PaySecure Systems` acumula pendientes críticas en la pasarela de pagos.

## 7. Fichero de proveedores de prueba

Los proveedores iniciales están en [`data/providers.json`](../../data/providers.json) y se cargan con la semilla de `server/db.js`. Para una carga manual, usar la API con el mismo formato:

```json
{
  "name": "Proveedor de prueba",
  "service": "Soporte",
  "criticality": "HIGH",
  "contract_reference": "CT-2026-999",
  "review_date": "2026-12-31",
  "contact_name": "Ana",
  "contact_email": "ana@example.com",
  "status": "ACTIVE",
  "assetIds": [1, 3]
}
```
