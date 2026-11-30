# VulnFollowUp

Plataforma de gestión y seguimiento de vulnerabilidades, migrada de PHP a una SPA React con API REST Node + SQLite.

## Requisitos

- Node.js 22.5 o superior (usa el módulo nativo `node:sqlite`; se ha probado con Node 26).
- npm.

> No se necesita MAMP, Apache ni MySQL. La información se guarda en `server/data/vulnfollowup.db`.

## Instalación

```bash
npm install
```

## Arranque

### Desarrollo

```bash
npm run dev
```

Inicia dos procesos a la vez:

- API REST en `http://localhost:4000`
- Frontend (Vite) en `http://localhost:5173`, con proxy de `/api` hacia la API.

### Producción

```bash
npm run build
npm start
```

La API sirve además el frontend compilado en `http://localhost:4000`.

## Acceso

| Perfil | Correo | Contraseña | Permisos |
| --- | --- | --- | --- |
| Administrador | `admin@vulnfollowup.com` | `admin123` | Acceso total, usuarios y configuración |
| Analista | `analista@vulnfollowup.com` | `analista123` | Alta/edición de activos y vulnerabilidades, remediación e importación |
| Visualizador | `viewer@vulnfollowup.com` | `viewer123` | Solo lectura |

En la pantalla de acceso también hay accesos rápidos por perfil. El token se guarda en `localStorage` y caduca a las 8 horas.

## Funcionalidad

- **Dashboard**: KPIs, distribución por severidad, estado de remediación, proveedores con revisiones vencidas y actividad reciente.
- **Vulnerabilidades**: CRUD completo, filtros combinados, ficha de detalle, comentarios, remediación con evidencia y control optimista de concurrencia (conflictos HTTP 409), informes CSV/JSON.
- **Activos**: inventario con filtros y CRUD.
- **Proveedores TIC**: registro DORA, criticidad, contratos, contactos, activos vinculados e informe de vulnerabilidades pendientes por proveedor.
- **Importación JSON**: carga masiva validada y transaccional (si un registro falla, no se guarda ninguno). Hay un ejemplo descargable en `public/ejemplo-importacion.json`.
- **Usuarios**: gestión de perfiles y estados.
- **Auditoría**: trazabilidad de altas, cambios, importaciones y accesos, con exportación JSON.
- **Configuración**: organización, zona horaria, formato de fecha, paginación y restablecimiento de datos de demostración.

La validación CVSS (3.1 y 4.0) comprueba versión, prefijo y métricas del vector, rango 0-10 y coherencia entre puntuación y severidad. La severidad se deriva siempre de la puntuación.

## Pruebas

Con la API en marcha:

```bash
npm run test:api          # 51 comprobaciones de autenticación, roles, CRUD, CVSS, filtros, importación, informes…
npm run test:concurrency  # 8 comprobaciones de actualizaciones simultáneas y resolución de conflictos
```

Ambas pruebas restablecen la base de datos al terminar.

## Estructura

```text
src/            SPA React (páginas, componentes, contexto, cliente API y estilos)
server/         API Express + SQLite (esquema, semilla y endpoints)
shared/         Constantes y validación CVSS compartidas entre cliente y servidor
scripts/        Pruebas automáticas de API y concurrencia
public/         Favicon y JSON de ejemplo para importar
dist/           Frontend compilado (generado por npm run build)
legacy-php/     Código PHP original, conservado como referencia histórica
```

El código PHP original se movió a `legacy-php/`; la aplicación activa ya no depende de él.
