# Modelo de datos y persistencia

Motor: **SQLite** con `PRAGMA foreign_keys = ON`, `journal_mode = WAL` y `busy_timeout = 5000`.
Esquema reproducible: [`database/schema.sql`](../../database/schema.sql). La aplicación lo crea al arrancar en `server/db.js`.

## 1. Diagrama entidad-relación

```mermaid
erDiagram
  USERS {
    INTEGER id PK
    TEXT name
    TEXT email UK
    TEXT password
    TEXT role
    INTEGER active
    TEXT last_login
  }
  ASSETS {
    INTEGER id PK
    TEXT name
    TEXT type
    TEXT owner
    TEXT environment
    TEXT status
  }
  PROVIDERS {
    INTEGER id PK
    TEXT name
    TEXT service
    TEXT criticality
    TEXT contract_reference
    TEXT review_date
    TEXT contact_name
    TEXT contact_email
    TEXT status
  }
  VULNERABILITIES {
    INTEGER id PK
    TEXT identifier UK
    TEXT title
    TEXT description
    TEXT type
    TEXT source
    TEXT published_date
    TEXT cvss_version
    TEXT vector
    REAL score
    TEXT severity
    TEXT status
    TEXT owner
    TEXT due_date
    TEXT evidence
    INTEGER version
  }
  COMMENTS {
    INTEGER id PK
    INTEGER vulnerability_id FK
    TEXT author
    TEXT body
    TEXT created_at
  }
  AUDIT_LOG {
    INTEGER id PK
    INTEGER user_id
    TEXT user_name
    TEXT action
    TEXT entity_type
    INTEGER entity_id
    TEXT details
    TEXT created_at
  }
  SETTINGS {
    INTEGER id PK
    TEXT organization_name
    TEXT timezone
    TEXT date_format
    INTEGER items_per_page
  }
  PROVIDER_ASSETS {
    INTEGER provider_id FK
    INTEGER asset_id FK
  }
  VULNERABILITY_ASSETS {
    INTEGER vulnerability_id FK
    INTEGER asset_id FK
  }

  PROVIDERS ||--o{ PROVIDER_ASSETS : presta
  ASSETS ||--o{ PROVIDER_ASSETS : depende_de
  VULNERABILITIES ||--o{ VULNERABILITY_ASSETS : afecta_a
  ASSETS ||--o{ VULNERABILITY_ASSETS : afectado_por
  VULNERABILITIES ||--o{ COMMENTS : tiene
  USERS ||--o{ AUDIT_LOG : genera
```

## 2. Relaciones N:M

- `vulnerability_assets(vulnerability_id, asset_id)`: una vulnerabilidad puede afectar a varios activos y un activo puede tener varias vulnerabilidades.
- `provider_assets(provider_id, asset_id)`: un proveedor puede prestar varios activos y un activo puede depender de varios proveedores.

Ambas usan clave primaria compuesta y `ON DELETE CASCADE` para evitar huérfanos.

## 3. Integridad y reglas

| Regla | Implementación |
| --- | --- |
| Correo de usuario único | `UNIQUE(email)` |
| Identificador de vulnerabilidad único | `UNIQUE(identifier)` |
| Rol válido | `CHECK (role IN ('ADMIN','ANALYST','VIEWER'))` |
| Puntuación CVSS 0-10 | Validación de aplicación + `CHECK (score BETWEEN 0 AND 10)` |
| Severidad coherente | Se deriva con `severityFromScore` y se valida en el servidor |
| Estado válido | `VULNERABILITIES.status` validado contra `VULN_STATUSES` |
| Activos existentes | `assetIdsExist` antes de insertar relaciones |
| Último ADMIN activo | No se puede desactivar ni eliminar el último administrador |
| Borrado de activo | Elimina sus vínculos con vulnerabilidades y proveedores en una transacción |

## 4. Transacciones

La importación y las altas/ediciones con relaciones usan `BEGIN` / `COMMIT` / `ROLLBACK`:

1. Se valida **todo** el fichero antes de escribir.
2. Si un registro falla, se devuelve 400 con la lista de errores y no se inserta nada.
3. Si falla una escritura inesperada, `ROLLBACK` deja la base en el estado anterior.

## 5. Concurrencia

`VULNERABILITIES.version` actúa como número de versión optimista. Las escrituras usan `WHERE id = ? AND version = ?` y la API responde 409 si otra persona modificó el registro. No se usan bloqueos pesimistas, por lo que las lecturas no se bloquean.

## 6. Datos iniciales

| Fichero | Contenido |
| --- | --- |
| `server/seed-data.js` | 8 usuarios, 8 activos, 5 proveedores, 24 vulnerabilidades, auditoría |
| `data/assets.json` | Activos exportados de la semilla |
| `data/providers.json` | Proveedores con `assetIds` |
| `data/vulnerabilities.json` | 24 vulnerabilidades con vector y puntuación |
| `public/ejemplo-importacion.json` | 20 vulnerabilidades para probar la importación |

Las contraseñas de la semilla se guardan como `scrypt$<salt>$<hash>`. Al arrancar, `server/db.js` migra automáticamente cualquier contraseña antigua en texto plano.

## 7. Consultas destacadas

- Dashboard por severidad y estado: agregaciones `GROUP BY` con índices `idx_vuln_status` e `idx_vuln_severity`.
- Vulnerabilidades por activo: `EXISTS` sobre `vulnerability_assets`.
- Proveedores con pendientes: `JOIN` con activos y suma condicional de severidad/estado.
- Auditoría: orden descendente por `id` e índice por fecha.

## 8. Estrategia de persistencia

`node:sqlite` es síncrono y ligero, adecuado para una herramienta interna y una demostración. El acceso está centralizado en `server/db.js`, y las consultas de negocio en `server/index.js`. Para un despliegue con más carga se migraría a PostgreSQL manteniendo el mismo contrato REST.
