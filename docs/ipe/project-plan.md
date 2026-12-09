# Plan de trabajo y organización del equipo

## 1. Roles

| Miembro | Rol principal | Responsabilidades |
| --- | --- | --- |
| Miembro A | Coordinación y backend | Planificación, API REST, autenticación, integración |
| Miembro B | Datos y calidad | Modelo E-R, SQLite, importación, pruebas de concurrencia |
| Miembro C | Frontend y documentación | SPA React, accesibilidad, informes, memoria y defensa |

> Sustituir «Miembro A/B/C» por los nombres reales antes de la entrega.

## 2. Diagrama de Gantt

```mermaid
gantt
  title Planificación VulnFollowUp (10 semanas)
  dateFormat  YYYY-MM-DD
  axisFormat  %d/%m
  section Análisis
  Requisitos y alcance            :a1, 2026-09-14, 7d
  Modelo E-R y wireframes         :a2, after a1, 7d
  section Backend
  API, auth y persistencia        :b1, after a2, 12d
  Importación y CVSS              :b2, after b1, 7d
  section Frontend
  Dashboard y layout              :c1, after a2, 10d
  CRUD y filtros                  :c2, after c1, 12d
  section Avanzado
  Proveedores y SGE               :d1, after b2, 7d
  Concurrencia y proceso hijo     :d2, after c2, 7d
  section Cierre
  Pruebas y documentación         :e1, after d2, 10d
  Memoria, vídeo y defensa        :e2, after e1, 7d
```

## 3. Tablero Kanban

| Backlog | En curso | Hecho |
| --- | --- | --- |
| App Android | — | SPA React |
| Backend Java | — | API REST Node |
| Docker / Electron | — | Informes y pruebas |
| Rate limiting y CSP | — | Hash scrypt |
| Integración NVD | — | Importación JSON |
| —— | —— | Proveedores TIC |
| —— | —— | Documentación transversal |

## 4. Hitos

| Hito | Fecha | Criterio de aceptación |
| --- | --- | --- |
| H1. Modelo y wireframes | Semana 2 | Diagrama E-R y pantallas principales |
| H2. API funcional | Semana 4 | Auth, activos y vulnerabilidades |
| H3. SPA conectada | Semana 6 | Dashboard y CRUD contra la API |
| H4. Concurrencia | Semana 8 | Prueba 409 reproducible |
| H5. Entrega | Semana 10 | Tests, memoria y vídeo |

## 5. Registro de contribuciones

| Tarea | Miembro A | Miembro B | Miembro C |
| --- | :---: | :---: | :---: |
| Requisitos | ✔ | ✔ | ✔ |
| Modelo de datos |  | ✔ |  |
| API y auth | ✔ | ✔ |  |
| React y estilos |  |  | ✔ |
| Pruebas | ✔ | ✔ | ✔ |
| Documentación | ✔ |  | ✔ |
| Vídeo y defensa | ✔ | ✔ | ✔ |

## 6. Rituales

- Reunión semanal de 30 minutos (acta en `docs/ipe/`).
- Revisión de pull requests entre al menos dos miembros.
- Demo interna al final de cada hito.
- Actualización del tablero Kanban antes de cada reunión.
