# Modelo de amenazas y controles de seguridad

## 1. Qué se protege

| Activo | Sensibilidad | Dónde está |
| --- | --- | --- |
| Credenciales y sesiones | Alta | `users.password`, token en `localStorage` |
| Inventario de activos y vulnerabilidades | Media-Alta | SQLite `vulnerabilities`, `assets` |
| Datos de proveedores TIC | Media | `providers`, `provider_assets` |
| Evidencias y comentarios | Media | `evidence`, `comments` |
| Auditoría | Media | `audit_log` |
| Informes exportados | Media | `server/data/reports/` |

No se usan datos personales reales ni se prueban ataques contra sistemas de terceros.

## 2. Actores y amenazas

| Actor | Amenaza | Control |
| --- | --- | --- |
| Usuario VIEWER | Intenta escribir o borrar | Comprobación de rol en backend (403) |
| Usuario ANALYST | Intenta administrar usuarios o configuración | Rutas `requireAuth('ADMIN')` |
| Atacante externo | Robo de token o fuerza bruta | Token HMAC con caducidad de 8 h; contraseñas con scrypt + salt |
| Usuario malicioso | Inyección SQL | Consultas parametrizadas (`?`) en todas las queries |
| Usuario malicioso | XSS en títulos/comentarios | React escapa por defecto; no se usa `dangerouslySetInnerHTML` |
| Usuario malicioso | Subida de ficheros peligrosos | Multer limita a `.json`, 5 MB y un fichero |
| Dos analistas | Pérdida de actualizaciones | Control optimista por `version` + 409 |
| Administrador | Borrar el último ADMIN | Regla de negocio que lo impide |
| Proceso de informes | Inyección de rutas | Nombre de fichero validado con expresión regular y `path.basename` |

## 3. Controles implementados

### Autenticación

- Token firmado con HMAC-SHA256 y secreto configurable (`VULNFOLLOWUP_SECRET`).
- Caducidad de 8 horas y verificación de usuario activo en cada petición.
- Contraseñas con **scrypt + salt aleatorio** (`server/passwords.js`).
- Migración automática de contraseñas antiguas en texto plano al arrancar.
- La API nunca devuelve el campo `password`.

### Autorización

- `requireAuth(...roles)` en todas las rutas protegidas.
- El rol se lee de la base de datos en cada petición, no del token.
- Reglas específicas: solo ADMIN borra, gestiona usuarios, configuración y proveedores.

### Validación de entrada

- Longitudes máximas, fechas `AAAA-MM-DD`, correo, enumeraciones y existencia de activos.
- CVSS: versión, prefijo del vector, métricas obligatorias, duplicados, rango y coherencia con la severidad.
- Importación: se valida el fichero completo antes de abrir la transacción.

### Datos y logs

- SQLite con claves foráneas y WAL.
- Consultas parametrizadas.
- La auditoría registra usuario, acción, entidad y detalle, sin contraseñas ni tokens.
- Los errores 500 no devuelven trazas internas al cliente.

### Cabeceras y red

- CORS explícito para el entorno de demo.
- Compresión gzip para reducir bytes transferidos.
- `Content-Disposition` y validación de nombres en la descarga de informes.

## 4. Riesgos residuales y mejoras recomendadas

| Riesgo | Estado | Mejora propuesta |
| --- | --- | --- |
| Token en `localStorage` | Aceptado en demo | Usar cookie `HttpOnly` + `SameSite` en producción |
| Sin límite de intentos de login | Pendiente | Rate limiting por IP/cuenta y bloqueo temporal |
| CORS `*` | Aceptado en demo | Restringir al dominio del cliente |
| Secreto por defecto | Peligroso en producción | Obligar a definir `VULNFOLLOWUP_SECRET` |
| Sin HTTPS | Entorno local | Terminar TLS en Nginx o proxy inverso |
| Sin CSP | Pendiente | Añadir cabeceras CSP y `X-Content-Type-Options` |
| Informes en disco sin caducidad | Bajo | Limpieza periódica de `server/data/reports/` |

## 5. Uso responsable

VulnFollowUp es una herramienta **defensiva y de gestión**. No escanea redes, no explota vulnerabilidades y no ataca sistemas. Todos los datos de la demo son sintéticos. La severidad CVSS es técnica; la prioridad operativa puede considerar exposición, criticidad del activo y fecha objetivo.
