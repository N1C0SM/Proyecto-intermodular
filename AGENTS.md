# Contexto del proyecto · VulnFollowUp

> Documento de traspaso para personas y asistentes de IA. Si eres una IA y te
> acaban de abrir este repositorio, lee esto antes de tocar código.
> Última actualización: diciembre de 2026.

## 1. Qué es

VulnFollowUp es una plataforma **defensiva** para registrar activos, vulnerabilidades
y proveedores TIC, priorizar por CVSS Base y documentar el ciclo de remediación.
**No** escanea redes, **no** explota vulnerabilidades y **no** prueba sistemas de
terceros. Todos los datos de demo son sintéticos o públicos.

Es un proyecto intermodular de DAM (curso 2026-2027).

## 2. Estado actual (importante)

- La entrega está **terminada y funcional** sobre React + Express + SQLite.
- El proyecto nació como una app **PHP/MySQL**. Se migró por completo a
  **React (SPA) + API REST Node** y la carpeta `legacy-php/` **se eliminó**.
  No queda código PHP en el repo.
- El alcance de esta entrega es el núcleo React/API. Quedan **fuera** (solo
  documentados como trabajo futuro): backend Java y app Android nativa.
- El repo está limpio (`git status` sin cambios) y el último commit es `170741d ready`.

## 3. Stack

| Capa | Tecnología | Dónde |
| --- | --- | --- |
| Frontend | React 19, Vite 6, React Router 6, Recharts, Lucide | `src/` |
| Backend | Node.js 22.5+, Express 4, Multer | `server/` |
| Base de datos | SQLite nativo (`node:sqlite`), WAL, claves foráneas | `server/db.js` |
| Reglas compartidas | Constantes de dominio y validación CVSS | `shared/` |
| Pruebas | Scripts Node ejecutables | `scripts/` |
| Esquema SQL | Script reproducible | `database/schema.sql` |
| Datos semilla | JSON + semilla | `data/`, `server/seed-data.js` |

## 4. Cómo arrancar

Requisito: **Node.js 22.5 o superior** (probado con Node 26). No hace falta
MAMP, Apache, MySQL ni PHP.

```bash
npm install
npm run dev      # API en :4000 + Vite en :5173 (proxy /api -> :4000)
```

Producción:

```bash
npm run build    # genera dist/
npm start        # sirve API + frontend compilado en :4000
```

La base de datos se crea y se siembra sola en `server/data/vulnfollowup.db`.
Está ignorada por Git, igual que `dist/` y los informes generados.

## 5. Cuentas de demo

| Rol | Email | Contraseña | Permisos |
| --- | --- | --- | --- |
| ADMIN | `admin@vulnfollowup.com` | `admin123` | Todo: usuarios, ajustes, proveedores, borrados |
| ANALYST | `analista@vulnfollowup.com` | `analista123` | Activos, vulnerabilidades, remediación, importar, informes |
| VIEWER | `viewer@vulnfollowup.com` | `viewer123` | Solo lectura |

El login también ofrece acceso rápido por rol. El token se guarda en
`localStorage` y caduca a las 8 horas.

## 6. Decisiones técnicas que conviene respetar

- **Autenticación:** token firmado con **HMAC-SHA256** (`crypto.createHmac`),
  enviado como `Authorization: Bearer <token>`. No es un JWT completo, aunque
  la variable interna se llame `JWT_SECRET`.
- **Contraseñas:** `scrypt$<salt>$<hash>` (`server/passwords.js`). Si hay una
  contraseña legada en texto plano, se migra automáticamente al arrancar.
- **Roles:** `ADMIN`, `ANALYST`, `VIEWER`. Se comprueban en el backend con
  `requireAuth(...roles)`, no solo en la UI.
- **Concurrencia optimista:** cada vulnerabilidad tiene `version`. Si se intenta
  actualizar con una versión antigua se devuelve **HTTP 409** y el cliente
  reintenta. No cambiar esto sin actualizar `scripts/concurrency-test.js`.
- **Importación JSON:** valida el fichero completo **antes** de escribir y usa
  transacción con rollback. Si algo falla, no deja datos a medias.
- **CVSS:** se aceptan 3.1 y 4.0; se valida coherencia entre versión, vector,
  puntuación y severidad (`shared/cvss.js`).
- **Informes:** el HTML se genera en un **proceso hijo** (`server/reports-worker.js`),
  no en el hilo de la API.
- **Auditoría:** se registran altas, cambios, borrados, logins e importaciones
  **sin** contraseñas ni tokens.
- **Idioma:** la UI y los mensajes de la API están en español; hay documentación
  y entregables en inglés en `docs/english/` y en el `README.md`.

## 7. Mapa del repositorio

```text
src/            SPA React: páginas, componentes, contextos, cliente API, estilos
server/         API Express, SQLite, semilla, hash de contraseñas, worker de informes
shared/         Constantes y validación CVSS compartidas cliente/servidor
scripts/        Pruebas de API, concurrencia, seguridad y medición de payload
database/       Esquema SQL reproducible
data/           JSON de semilla (activos, proveedores, vulnerabilidades)
public/         Favicon y JSON de ejemplo para importar
docs/           Documentación completa (ES/EN)
dist/           Build de producción (generado, ignorado en Git)
```

Rutas clave:

- `server/index.js` — **todos** los endpoints de la API.
- `server/db.js` — esquema, conexión y helpers (`audit`, `resetDatabase`).
- `src/App.jsx` — rutas y layout.
- `src/pages/` — Dashboard, Assets, Vulnerabilities, Providers, Users, Audit, ImportData, Settings, Login.
- `src/api/client.js` — wrapper de `fetch` con token.

## 8. Pruebas

Con la API en marcha:

```bash
npm run test:api          # 67 comprobaciones: auth, roles, CRUD, CVSS, filtros, importación, informes
npm run test:concurrency  # 8 comprobaciones: actualizaciones simultáneas y 409
npm run test:security     # 6 comprobaciones: hashes scrypt y no exponer contraseñas
npm run measure:payload   # ahorro con gzip para el informe de sostenibilidad
```

Último resultado conocido: **67/67 API, 8/8 concurrencia, 6/6 seguridad** y build correcto.

## 9. Documentación existente

Empieza por [`docs/README.md`](docs/README.md). Lo más útil:

- [`docs/PLAN-INTERMODULAR.md`](docs/PLAN-INTERMODULAR.md) — alcance, arquitectura y requisitos con su estado.
- [`docs/api/API.md`](docs/api/API.md) — contrato HTTP completo con ejemplos.
- [`docs/database/ER.md`](docs/database/ER.md) — modelo entidad-relación.
- [`docs/seguridad/modelo-amenazas.md`](docs/seguridad/modelo-amenazas.md) — modelo de amenazas.
- [`docs/testing.md`](docs/testing.md) — evidencias de pruebas.
- [`docs/memoria/MEMORIA.md`](docs/memoria/MEMORIA.md) — memoria completa del proyecto.
- [`docs/english/`](docs/english/) — glosario, executive summary, guion de demo y defensa.
- [`docs/ipe/`](docs/ipe/), [`docs/sge/`](docs/sge/), [`docs/digitalizacion/`](docs/digitalizacion/), [`docs/sostenibilidad/`](docs/sostenibilidad/) — entregables transversales.

## 10. Pendiente / trabajo futuro

Documentado pero **no implementado** en esta entrega:

- Backend Java (JDBC/JPA, `ExecutorService`, `ProcessBuilder`).
- App Android nativa que consuma la API.
- Docker / Electron.

Si se retoma cualquiera de estos, el contrato HTTP de `docs/api/API.md` es la
referencia estable.

## 11. Convenciones para cambios

- Mantén el estilo y la estructura existentes (componentes en `src/pages`,
  estilos en `src/styles`, lógica de dominio en `shared/`).
- No introduzcas secretos, datos personales reales ni credenciales en el repo.
- Si tocas autenticación, concurrencia, CVSS o importación, ejecuta las pruebas.
- Si cambias la API, actualiza `docs/api/API.md` y este documento.
- No hace falta recrear la base de datos a mano: se genera sola al arrancar.
