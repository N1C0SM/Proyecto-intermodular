# Plan del proyecto intermodular · VulnFollowUp

> Documento vivo. Refleja el estado real del repositorio a fecha de la última entrega.

## 1. Objetivo

VulnFollowUp es una plataforma defensiva para registrar activos, vulnerabilidades y proveedores TIC, priorizar por CVSS Base y documentar el ciclo de remediación. No escanea redes ni explota vulnerabilidades: trabaja con datos sintéticos o públicos.

## 2. Alcance de esta entrega

La entrega se ha concentrado en el **núcleo técnico React/API**:

- SPA React (cliente principal para ADMIN y ANALYST).
- API REST en Node.js + Express.
- Persistencia SQLite con `node:sqlite`.
- Autenticación por token y tres roles.
- CVSS 3.1 / 4.0 con validación de coherencia.
- Importación JSON transaccional.
- Concurrencia con control optimista de versión (HTTP 409).
- Dashboard, informes CSV/JSON/HTML y proceso externo de generación.
- Documentación técnica y transversal.

Quedan **fuera de esta entrega**, por decisión de alcance: backend Java (JDBC/JPA, ExecutorService, ProcessBuilder) y aplicación Android nativa. La documentación indica dónde encajarían y qué contrato HTTP consumirían.

## 3. Arquitectura

```mermaid
flowchart LR
  U[Usuario ADMIN / ANALYST / VIEWER] --> SPA[SPA React + Vite]
  SPA -->|fetch /api| API[API REST Express]
  API --> AUTH[Autenticación HMAC + roles]
  API --> DB[(SQLite WAL)]
  API -->|spawn| W[Proceso hijo de informes]
  W --> F[CSV / HTML en server/data/reports]
  API --> LOG[Auditoría]
```

| Capa | Tecnología | Ubicación |
| --- | --- | --- |
| Cliente | React 19, React Router 6, Recharts, Lucide | `src/` |
| API | Node.js 22+, Express 4, Multer | `server/` |
| Datos | SQLite nativo (`node:sqlite`), WAL, claves foráneas | `server/db.js` |
| Reglas compartidas | Constantes y validación CVSS | `shared/` |
| Pruebas | Scripts Node ejecutables | `scripts/` |
| Datos iniciales | JSON + semilla | `data/`, `server/seed-data.js` |
| Esquema SQL | Script reproducible | `database/schema.sql` |

## 4. Requisitos del enunciado y estado

Leyenda: ✅ implementado · ⚠️ parcial o mejorable · ❌ no incluido en esta entrega.

| Requisito | Estado | Evidencia |
| --- | --- | --- |
| Autenticación ADMIN / ANALYST / VIEWER | ✅ | `POST /api/auth/login`, roles comprobados en backend |
| Contraseñas no en texto plano | ✅ | scrypt + salt (`server/passwords.js`) y migración automática |
| Gestión de activos (nombre, tipo, responsable, entorno, estado) | ✅ | `src/pages/Assets.jsx`, `/api/assets` |
| CRUD de vulnerabilidades y cambio de estado | ✅ | `src/pages/Vulnerabilities.jsx`, `/api/vulnerabilities` |
| Ciclo ABIERTA → PENDIENTE → RESUELTA → CERRADA | ✅ | `PATCH /api/vulnerabilities/:id/status` |
| Asociación N:M vulnerabilidad-activos | ✅ | Tabla `vulnerability_assets` |
| CVSS 3.1/4.0: versión, vector, puntuación y severidad | ✅ | `shared/cvss.js`, `POST /:id/assessment` |
| Rechazo de versión/vector/severidad incoherentes | ✅ | 4 comprobaciones en `npm run test:api` |
| Filtros por severidad, estado, activo, responsable y rango | ✅ | `GET /api/vulnerabilities` |
| Servicio REST común | ✅ | API documentada en `docs/api/API.md` |
| Importación JSON con control de errores y transacción | ✅ | `POST /api/import`, rollback completo |
| Al menos 20 vulnerabilidades de ejemplo | ✅ | `public/ejemplo-importacion.json` (20) y semilla (24) |
| Prueba de concurrencia sin pérdida de información | ✅ | `npm run test:concurrency` (8 comprobaciones) |
| Dashboard por severidad y estado | ✅ | `GET /api/dashboard` y `/dashboard/summary` |
| Proveedores TIC vinculados a activos | ✅ | `/api/providers`, `provider_assets` |
| Informe de pendientes por proveedor | ✅ | `GET /api/providers/:id/report` |
| Regla de negocio de proveedor en riesgo | ✅ | `atRisk` = crítico con pendientes críticas o revisión vencida |
| Generación de informe mediante proceso externo | ✅ | `POST /api/reports/generate` + `server/reports-worker.js` |
| Logs sin datos sensibles | ✅ | Auditoría sin contraseñas ni tokens |
| Modelo de amenazas | ✅ | `docs/seguridad/modelo-amenazas.md` |
| Documentación en inglés | ✅ | `README.md`, `docs/english/` |
| Memoria, presupuesto, Lean Canvas, BPMN, ODS | ✅ | `docs/memoria/`, `docs/ipe/`, `docs/sge/`, `docs/digitalizacion/`, `docs/sostenibilidad/` |
| Cliente de escritorio / SPA | ✅ | SPA React |
| Aplicación Android | ❌ | Fuera de alcance; contrato listo en `docs/api/API.md` |
| Backend Java (JDBC/JPA, ExecutorService) | ❌ | Fuera de alcance; la API cubre el contrato funcional |
| Empaquetado Docker / Electron | ❌ | Fuera de alcance de esta entrega |

## 5. Reparto de trabajo por módulos

| Módulo | Parte del proyecto | Documento principal |
| --- | --- | --- |
| Acceso a Datos | Modelo, SQL, transacciones, importación | `docs/database/ER.md`, `database/schema.sql` |
| Programación de Servicios y Procesos | API, concurrencia, proceso hijo, logs | `docs/api/API.md`, `docs/testing.md` |
| Desarrollo de Interfaces | SPA, componentes, accesibilidad, informes | `docs/wireframes.md`, `src/` |
| PMDM | Contrato para la app Android (no incluida) | `docs/api/API.md` |
| Sistemas de Gestión Empresarial | Proveedores TIC y regla de negocio | `docs/sge/proceso-proveedores.md` |
| Ampliación de Inglés | README, glosario, executive summary | `docs/english/` |
| Inglés Profesional | Vídeo y defensa | `docs/english/demo-script.md` |
| IPE II | Lean Canvas, DAFO, presupuesto, actas | `docs/ipe/` |
| Digitalización | Informe y flujo de datos | `docs/digitalizacion/informe.md` |
| Sostenibilidad | Impacto, ODS y mediciones | `docs/sostenibilidad/` |

## 6. Plan de trabajo (resumen)

| Fase | Semanas | Entregable |
| --- | --- | --- |
| F1. Análisis y modelo | 1-2 | Requisitos, modelo E-R, wireframes |
| F2. Backend y datos | 3-5 | API, SQLite, auth, importación |
| F3. Cliente React | 5-7 | Dashboard, CRUD, filtros, detalle |
| F4. Proveedores y SGE | 7-8 | Módulo de proveedores e informe |
| F5. Concurrencia e informes | 8-9 | Prueba 409, proceso hijo |
| F6. Documentación y defensa | 9-10 | Memoria, inglés, presupuesto, vídeo |

El detalle con roles y diagrama de Gantt está en `docs/ipe/project-plan.md`.

## 7. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
| --- | --- | --- |
| Pérdida de actualizaciones concurrentes | Alto | Control optimista por `version` + 409 + reintento |
| Contraseñas expuestas | Crítico | scrypt con salt, migración y tests |
| Importación parcial | Alto | Validación previa y transacción con rollback |
| Datos sintéticos poco realistas | Medio | Semilla de 24 vulnerabilidades y 5 proveedores |
| Falta de app Android | Medio | API documentada y contrato estable para futuras apps |
| Documentación desactualizada | Medio | `npm run test:api` y revisión de docs en cada entrega |

## 8. Cómo ejecutar y verificar

```bash
npm install
npm run dev          # API :4000 + Vite :5173
npm run build        # compila la SPA
npm start            # API + frontend compilado en :4000

# Con la API en marcha:
npm run test:api
npm run test:concurrency
npm run test:security
npm run measure:payload
```
