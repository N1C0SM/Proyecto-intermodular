# VulnFollowUp

Plataforma defensiva para gestionar, priorizar y documentar vulnerabilidades y el riesgo de proveedores TIC. SPA React con API REST y SQLite.

> **Uso responsable:** VulnFollowUp es una herramienta defensiva y de gestión. No escanea redes, no explota vulnerabilidades y no prueba ataques contra sistemas de terceros. Los datos de la demo son sintéticos o públicos.

## 1. Funcionalidad

- **Activos:** inventario con tipo, responsable, entorno y estado.
- **Vulnerabilidades:** CVE o identificador interno, descripción, activos afectados, CVSS Base 3.1/4.0, severidad, responsable, fecha objetivo y estado.
- **Remediación:** ABIERTA → PENDIENTE DE REMEDIACIÓN → RESUELTA → CERRADA, con evidencias y comentarios.
- **Priorización:** filtros por severidad, estado, activo, responsable y rango de puntuación.
- **Proveedores TIC (DORA):** proveedores vinculados a activos, revisión de contratos e informe de pendientes.
- **Dashboard:** totales, severidad, estado, registros recientes y riesgo de proveedores.
- **Importación:** JSON transaccional con validación completa y rollback.
- **Informes:** CSV, JSON y HTML; el HTML se genera con un proceso hijo.
- **Auditoría:** altas, cambios, borrados, accesos e importaciones.
- **Seguridad:** tres roles, contraseñas con scrypt + salt y control optimista de concurrencia.

## 2. Tecnologías

| Capa | Tecnología |
| --- | --- |
| Frontend | React 19, Vite 6, React Router 6, Recharts, Lucide |
| Backend | Node.js 22.5+, Express 4, Multer |
| Base de datos | SQLite con `node:sqlite` (WAL, claves foráneas) |
| Lógica compartida | Validación CVSS y constantes en `shared/` |
| Pruebas | Scripts Node de API, concurrencia, seguridad y medición |

## 3. Requisitos

- Node.js 22.5 o superior (probado con Node 26).
- npm.

No se necesita MAMP, Apache, MySQL ni PHP. La información se guarda en `server/data/vulnfollowup.db`.

## 4. Instalación y arranque

```bash
npm install
npm run dev
```

Inicia:

- API REST: `http://localhost:4000`
- Frontend Vite: `http://localhost:5173` (proxy de `/api` hacia la API)

### Producción

```bash
npm run build
npm start
```

La API sirve el frontend compilado en `http://localhost:4000`.

## 5. Acceso de demostración

| Perfil | Correo | Contraseña | Permisos |
| --- | --- | --- | --- |
| Administrador | `admin@vulnfollowup.com` | `admin123` | Acceso total, usuarios, configuración, proveedores y borrados |
| Analista | `analista@vulnfollowup.com` | `analista123` | Activos, vulnerabilidades, remediación, importación e informes |
| Visualizador | `viewer@vulnfollowup.com` | `viewer123` | Solo lectura |

La pantalla de acceso ofrece accesos rápidos por perfil. El token se guarda en `localStorage` y caduca a las 8 horas.

Las contraseñas se almacenan como `scrypt$<salt>$<hash>`. Al arrancar, cualquier contraseña antigua en texto plano se migra automáticamente.

## 6. Pruebas

Con la API en marcha:

```bash
npm run test:api          # 67 comprobaciones
npm run test:concurrency  # 8 comprobaciones
npm run test:security     # 6 comprobaciones
npm run measure:payload   # ahorro de gzip
```

Últimos resultados: **67/67 API, 8/8 concurrencia, 6/6 seguridad** y build de producción correcto.

## 7. Estructura

```text
src/            SPA React (páginas, componentes, contextos, cliente API y estilos)
server/         API Express, esquema SQLite, semilla, hash y proceso de informes
shared/         Constantes y validación CVSS compartidas
scripts/        Pruebas de API, concurrencia, seguridad y medición
database/       Esquema SQL reproducible
data/           JSON de activos, proveedores y vulnerabilidades
public/         Favicon y JSON de ejemplo para importar
docs/           Documentación completa (ES/EN)
dist/           Frontend compilado (generado por npm run build)
```

## 8. Documentación

Empieza en [`docs/README.md`](docs/README.md). Para un traspaso rápido a otra persona o asistente de IA, lee [`AGENTS.md`](AGENTS.md). Destacados:

- [`docs/api/API.md`](docs/api/API.md) — contrato HTTP con ejemplos.
- [`docs/database/ER.md`](docs/database/ER.md) — modelo entidad-relación.
- [`docs/seguridad/modelo-amenazas.md`](docs/seguridad/modelo-amenazas.md) — modelo de amenazas.
- [`docs/testing.md`](docs/testing.md) — evidencias de pruebas.
- [`docs/english/`](docs/english/) — glosario, executive summary y guion de defensa.
- [`docs/ipe/`](docs/ipe/) — Lean Canvas, DAFO, presupuesto y plan.
- [`docs/sge/proceso-proveedores.md`](docs/sge/proceso-proveedores.md) — proceso BPMN.
- [`docs/digitalizacion/informe.md`](docs/digitalizacion/informe.md) — informe de digitalización.
- [`docs/sostenibilidad/informe.md`](docs/sostenibilidad/informe.md) — informe de sostenibilidad.
- [`docs/memoria/MEMORIA.md`](docs/memoria/MEMORIA.md) — memoria completa.

English README: [`README.md`](README.md).

## 9. Alcance

Esta entrega se centra en el núcleo React/API. El backend Java y la app Android se documentan como trabajo futuro en [`docs/PLAN-INTERMODULAR.md`](docs/PLAN-INTERMODULAR.md). El contrato REST está listo para que esos clientes lo consuman.

## 10. Licencia y datos

Proyecto académico del módulo intermodular de DAM 2026-2027. Los datos de la demo son sintéticos. No incluir datos personales reales ni secretos de producción.
