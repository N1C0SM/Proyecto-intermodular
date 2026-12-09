# VulnFollowUp · Memoria del proyecto intermodular

**Ciclo:** CFGS Desarrollo de Aplicaciones Multiplataforma (DAM) · 2.º curso
**Curso académico:** 2026-2027
**Centro:** Instituto Nebrija de Formación Profesional
**Equipo:** Miembro A, Miembro B, Miembro C
**Repositorio:** enlace al repositorio del equipo

---

## Resumen ejecutivo

VulnFollowUp es una plataforma defensiva para registrar activos, vulnerabilidades y proveedores TIC, priorizar el riesgo con CVSS Base y documentar el ciclo de remediación. La solución entregada es una SPA React conectada a una API REST Node.js con base de datos SQLite. Incluye autenticación con tres roles, validación CVSS 3.1/4.0, importación JSON transaccional, control optimista de concurrencia, dashboard, informes CSV/JSON/HTML y un módulo de proveedores TIC orientado a DORA.

El proyecto se ha desarrollado con datos sintéticos y no realiza escaneos ni explotación. La entrega se ha centrado en el núcleo técnico React/API y en la documentación completa; el backend Java y la app Android se documentan como trabajo futuro.

---

## 1. Introducción y contexto

Las entidades financieras dependen cada vez más de servicios TIC externos. DORA (Reglamento UE 2022/2554) les exige conocer sus activos, evaluar el riesgo de sus proveedores y conservar evidencias de las medidas adoptadas. Las pequeñas empresas proveedoras necesitan una herramienta asequible para responder a esas exigencias sin implantar una plataforma enterprise.

VulnFollowUp cubre ese hueco: organiza la información, la hace trazable y genera informes comprensibles para el cliente. No es un escáner de vulnerabilidades ni una certificación legal.

### 1.1 Casos de uso obligatorios

| Caso | Actor | Resultado |
| --- | --- | --- |
| CU1. Preparar el entorno | ADMIN / técnico | Base creada con usuarios, activos y datos de prueba |
| CU2. Registrar un activo | ANALYST | Activo validado y guardado |
| CU3. Registrar una vulnerabilidad | ANALYST | Vulnerabilidad ABIERTA con CVSS y activos |
| CU4. Gestionar la remediación | ANALYST | Estado, responsable y evidencia actualizados |
| CU5. Consultar evidencias | VIEWER / cliente | Filtros y resumen de riesgos abiertos y cerrados |

---

## 2. Objetivos

### Objetivo general

Desarrollar una plataforma cliente-servidor que permita gestionar el ciclo de vida de las vulnerabilidades y las dependencias de proveedores TIC, con persistencia, concurrencia, informes y una interfaz accesible.

### Objetivos específicos

1. Diseñar un modelo de datos normalizado con relaciones N:M.
2. Implementar una API REST con autenticación y autorización por roles.
3. Validar CVSS Base sin reimplementar la fórmula completa.
4. Garantizar importaciones atómicas y actualizaciones concurrentes seguras.
5. Construir una SPA React usable por ADMIN y ANALYST.
6. Documentar el producto en español e inglés.
7. Analizar viabilidad, digitalización y sostenibilidad.

---

## 3. Alcance

### Incluido

- Autenticación ADMIN, ANALYST y VIEWER.
- Activos: alta, edición, consulta, desactivación y borrado.
- Vulnerabilidades: CRUD, filtros, detalle, comentarios y evidencias.
- CVSS 3.1 y 4.0 con validación de coherencia.
- Importación JSON con rollback.
- Concurrencia con control optimista y HTTP 409.
- Dashboard, auditoría e informes.
- Proveedores TIC, vínculos con activos e informe de pendientes.
- Proceso externo de generación de informes.
- Pruebas automatizadas y documentación transversal.

### No incluido

- Escaneo de redes o explotación de vulnerabilidades.
- Backend Java con JDBC/JPA, ExecutorService y ProcessBuilder.
- Aplicación Android nativa.
- Empaquetado Docker/Electron.
- Datos personales reales.

---

## 4. Arquitectura

```mermaid
flowchart TB
  subgraph Cliente
    R[React 19 + Vite]
  end
  subgraph Servidor
    A[Express REST API]
    AU[Auth HMAC + roles]
    G[Middleware gzip]
    W[Proceso hijo de informes]
  end
  DB[(SQLite WAL)]
  R -->|fetch /api| A
  A --> AU
  A --> G
  A --> DB
  A -->|spawn| W
  W --> F[CSV / HTML]
```

### Decisiones técnicas

| Decisión | Justificación | Alternativa descartada |
| --- | --- | --- |
| React + Vite | Componentes, rapidez de desarrollo y build optimizado | Angular/Vue, más curva inicial |
| Express | API ligera y bien conocida | Spring Boot (fuera de alcance) |
| SQLite nativo | Cero configuración, transaccional, ideal para demo | PostgreSQL, más infraestructura |
| Token HMAC propio | Simplicidad didáctica y control del formato | JWT con dependencia externa |
| scrypt | Hash resistente a fuerza bruta, nativo en Node | SHA-256 simple, insuficiente |
| Control optimista | Evita bloqueos y pérdida de actualizaciones | Bloqueo pesimista |

---

## 5. Modelo de datos

El detalle está en [`docs/database/ER.md`](../database/ER.md) y el script en [`database/schema.sql`](../../database/schema.sql).

Entidades principales:

- `users`: credenciales, rol y estado.
- `assets`: inventario con responsable y entorno.
- `vulnerabilities`: CVSS, estado, responsable, fechas y evidencia.
- `providers`: registro DORA.
- `vulnerability_assets` y `provider_assets`: relaciones N:M.
- `comments`: seguimiento.
- `audit_log`: trazabilidad.
- `settings`: configuración regional.

### Integridad

- Claves foráneas activas.
- Identificadores únicos.
- Validación de roles y estados.
- Transacciones con rollback.
- Campo `version` para concurrencia.

---

## 6. API REST

Documentación completa con ejemplos: [`docs/api/API.md`](../api/API.md).

| Área | Endpoints principales |
| --- | --- |
| Auth | `POST /api/auth/login`, `GET /api/auth/me`, `POST /api/auth/logout` |
| Salud | `GET /api/health` |
| Dashboard | `GET /api/dashboard`, `GET /api/dashboard/summary` |
| Activos | `GET/POST /api/assets`, `PUT/DELETE /api/assets/:id` |
| Vulnerabilidades | `GET/POST /api/vulnerabilities`, `GET/PUT/DELETE /:id` |
| Remediación | `PATCH /api/vulnerabilities/:id/status` |
| CVSS | `POST /api/vulnerabilities/:id/assessment` |
| Comentarios | `POST /api/vulnerabilities/:id/comments` |
| Proveedores | `GET/POST /api/providers`, `GET /:id/report`, `PUT/DELETE /:id` |
| Importación | `POST /api/import` |
| Informes | `GET /api/reports/vulnerabilities`, `GET /api/reports/providers`, `POST /api/reports/generate` |
| Auditoría | `GET /api/audit` |
| Usuarios | `GET/POST /api/users`, `PUT/DELETE /api/users/:id` |

### Formato de error

```json
{ "error": "Mensaje legible", "errors": ["Detalle"] }
```

### Roles

| Acción | ADMIN | ANALYST | VIEWER |
| --- | :---: | :---: | :---: |
| Consultar | ✔ | ✔ | ✔ |
| Crear/editar activos y vulnerabilidades | ✔ | ✔ | — |
| Remediación y comentarios | ✔ | ✔ | — |
| Importar | ✔ | ✔ | — |
| Gestionar usuarios/configuración | ✔ | — | — |
| Gestionar proveedores | ✔ | — | — |
| Borrar | ✔ | — | — |

---

## 7. Cliente React

### Estructura

- `src/pages/`: Login, Dashboard, Vulnerabilidades, Activos, Proveedores, Importar, Usuarios, Auditoría, Configuración, 404.
- `src/components/`: Layout, Sidebar y librería de UI.
- `src/context/`: autenticación y toasts.
- `src/api/client.js`: cliente fetch con token y descarga de informes.
- `src/styles/`: base, layout y páginas.

### Pantallas principales

1. **Login** con accesos rápidos por rol.
2. **Dashboard** con KPIs, donut de severidad, barras de estado y tablas recientes.
3. **Vulnerabilidades** con filtros combinados, tabla paginada, alta/edición, detalle, comentarios y remediación.
4. **Activos** con inventario y contadores de vulnerabilidades.
5. **Proveedores** con criticidad, pendientes, revisión e informe individual.
6. **Importar** con drag & drop, vista previa y errores.
7. **Usuarios**, **Auditoría** y **Configuración**.

### Accesibilidad

- Foco visible, etiquetas asociadas, `aria-label` en iconos.
- Modales con `role="dialog"` y `aria-modal`.
- Contraste alto y badges con texto, no solo color.
- Tablas con scroll horizontal en móvil.

Detalle en [`docs/wireframes.md`](../wireframes.md).

---

## 8. CVSS

Se guardan versión, vector y puntuación Base. La severidad se deriva:

| Puntuación | Severidad |
| --- | --- |
| 0,0 | Ninguna |
| 0,1-3,9 | Baja |
| 4,0-6,9 | Media |
| 7,0-8,9 | Alta |
| 9,0-10,0 | Crítica |

Validaciones:

1. Versión 3.1 o 4.0.
2. Prefijo `CVSS:<versión>/`.
3. Métricas Base obligatorias.
4. Sin métricas duplicadas.
5. Puntuación numérica entre 0 y 10.
6. Coherencia entre severidad declarada y calculada.

La aplicación **no calcula** la fórmula: valida coherencia y conserva los datos. El vector se muestra junto a la puntuación en el detalle.

---

## 9. Seguridad

- Contraseñas con scrypt y salt; migración automática de texto plano.
- Token HMAC-SHA256 con caducidad de 8 horas.
- Autorización en backend basada en el rol almacenado.
- Consultas SQL parametrizadas.
- Validación de todas las entradas.
- Multer limita a `.json` y 5 MB.
- La API no devuelve contraseñas.
- Logs de auditoría sin secretos.
- Nombres de informes validados antes de descargar.

Riesgos residuales: falta rate limiting, CSP, HTTPS y cookies HttpOnly. Detalle en [`docs/seguridad/modelo-amenazas.md`](../seguridad/modelo-amenazas.md).

---

## 10. Concurrencia y procesos

### Recurso compartido

El estado y la versión de una vulnerabilidad. Dos analistas pueden intentar cambiar el estado a la vez.

### Solución

```sql
UPDATE vulnerabilities
SET status = ?, evidence = ?, owner = ?, due_date = ?, version = version + 1
WHERE id = ? AND version = ?
```

Si no se actualiza ninguna fila, se responde **409** con el registro actual. El cliente puede recargar y reintentar.

### Prueba

`npm run test:concurrency` lanza dos peticiones simultáneas y comprueba que solo una prospera, que la evidencia no se pierde y que la versión avanza una sola vez.

### Proceso externo

`POST /api/reports/generate` lanza `server/reports-worker.js` con `child_process.spawn`. El hijo escribe CSV/HTML, devuelve un resumen JSON y el padre registra la operación en auditoría. Hay un timeout de 15 segundos.

---

## 11. Proveedores TIC (SGE)

Proceso y BPMN: [`docs/sge/proceso-proveedores.md`](../sge/proceso-proveedores.md).

- Cada proveedor se vincula a uno o varios activos.
- Criticidad LOW/MEDIUM/HIGH/CRITICAL.
- Regla de riesgo: crítico con pendientes críticas o revisión vencida.
- Informe individual y agregado de pendientes.
- Solo ADMIN gestiona; ANALYST y VIEWER consultan.

---

## 12. Pruebas

| Prueba | Resultado |
| --- | --- |
| `npm run test:api` | 67 correctas, 0 fallidas |
| `npm run test:concurrency` | 8 correctas, 0 fallidas |
| `npm run test:security` | 6 correctas, 0 fallidas |
| `npm run build` | 2019 módulos, sin errores |

Detalle en [`docs/testing.md`](../testing.md).

---

## 13. Sostenibilidad

Medición real con `npm run measure:payload`:

| Ruta | Sin gzip | Con gzip | Ahorro |
| --- | ---: | ---: | ---: |
| `/api/vulnerabilities` | 15 530 B | 2 956 B | 81,0 % |
| `/api/dashboard` | 1 961 B | 730 B | 62,8 % |
| `/api/providers` | 2 391 B | 756 B | 68,4 % |
| `/api/audit` | 2 065 B | 639 B | 69,1 % |

Además: índices SQLite, WAL, paginación en cliente y datos de demo pequeños. Relación con ODS 8, 9, 12 y 16 en [`docs/sostenibilidad/informe.md`](../sostenibilidad/informe.md).

---

## 14. Digitalización y viabilidad

- Informe de digitalización: [`docs/digitalizacion/informe.md`](../digitalizacion/informe.md).
- Lean Canvas: [`docs/ipe/lean-canvas.md`](../ipe/lean-canvas.md).
- DAFO y competencia: [`docs/ipe/dafo.md`](../ipe/dafo.md), [`docs/ipe/competition.md`](../ipe/competition.md).
- Presupuesto: 2 492 € de coste y 69 €/mes de suscripción; punto de equilibrio en ~44 clientes-mes.

---

## 15. Conclusiones y autoevaluación

### Logros

- Producto funcional con flujo completo de gestión y remediación.
- Seguridad básica sólida: hash, roles y validación.
- Concurrencia demostrable y sin pérdida de datos.
- Informes y proceso externo.
- Documentación extensa y bilingüe.

### Dificultades

- Equilibrar alcance y tiempo: se descartaron Android y Java.
- Validar CVSS sin implementar la fórmula.
- Medir concurrencia de forma reproducible.
- Mantener la documentación alineada con la API.

### Reflexión

El proyecto demuestra que una herramienta pequeña puede aportar valor real si está bien enfocada. La siguiente mejora no sería añadir más pantallas, sino reforzar seguridad (rate limiting, HTTPS, CSP), añadir la app Android y automatizar la medición de sostenibilidad en cada entrega.

---

## 16. Trabajo futuro

1. Backend Java (Spring Boot/JDBC) manteniendo el contrato REST.
2. App Android con Retrofit y caché local.
3. Docker/Electron para despliegue.
4. Rate limiting, CSP, HTTPS y cookies HttpOnly.
5. Integración con NVD y gestor de tickets.
6. Informes PDF y notificaciones de vencimiento.
7. Pruebas E2E con Playwright.

---

## 17. Bibliografía

- FIRST. Calculadora CVSS v3.1: https://www.first.org/cvss/calculator/3.1
- FIRST. Calculadora CVSS v4.0: https://www.first.org/cvss/calculator/4.0
- NIST. National Vulnerability Database: https://nvd.nist.gov
- MITRE. Programa CVE: https://www.cve.org
- Reglamento (UE) 2022/2554 (DORA): https://eur-lex.europa.eu/eli/reg/2022/2554/oj
- Naciones Unidas. ODS: https://www.un.org/sustainabledevelopment/es/
- Green Software Foundation: https://learn.greensoftware.foundation

---

## 18. Anexos

- [`docs/api/API.md`](../api/API.md): contrato HTTP.
- [`docs/database/ER.md`](../database/ER.md): modelo de datos.
- [`docs/testing.md`](../testing.md): pruebas.
- [`docs/english/`](../english/): glosario, executive summary y guion de defensa.
- [`docs/ipe/`](../ipe/): viabilidad y gestión del equipo.
- [`docs/sge/proceso-proveedores.md`](../sge/proceso-proveedores.md): proceso de proveedores.
- [`docs/sostenibilidad/`](../sostenibilidad/): impacto y decálogo.
- [`docs/declaracion-ia.md`](../declaracion-ia.md): uso de IA.

### Contribuciones individuales

| Miembro | Contribución principal | Porcentaje estimado |
| --- | --- | ---: |
| Miembro A | API, autenticación, integración, coordinación | 34 % |
| Miembro B | Modelo de datos, importación, pruebas | 33 % |
| Miembro C | React, estilos, documentación y defensa | 33 % |
