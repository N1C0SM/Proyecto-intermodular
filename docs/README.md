# Documentación de VulnFollowUp

Índice de la documentación del proyecto intermodular. Cada carpeta agrupa las evidencias de un módulo.

| Carpeta / archivo | Módulo | Contenido |
| --- | --- | --- |
| [`../AGENTS.md`](../AGENTS.md) | Todos | Contexto de traspaso para personas y asistentes de IA: estado, stack, arranque y decisiones |
| [`PLAN-INTERMODULAR.md`](PLAN-INTERMODULAR.md) | Todos | Alcance, arquitectura, estado de requisitos y plan de trabajo |
| [`api/API.md`](api/API.md) | PSP / DI / PMDM | Contrato HTTP completo con ejemplos reales |
| [`database/ER.md`](database/ER.md) | Acceso a Datos | Modelo entidad-relación, integridad y transacciones |
| [`seguridad/modelo-amenazas.md`](seguridad/modelo-amenazas.md) | Todos | Modelo de amenazas y controles implementados |
| [`testing.md`](testing.md) | PSP / AD | Pruebas de API, concurrencia y seguridad |
| [`wireframes.md`](wireframes.md) | Desarrollo de Interfaces | Wireframes, guía de estilo y accesibilidad |
| [`memoria/MEMORIA.md`](memoria/MEMORIA.md) | Todos | Guion completo de la memoria (exportable a PDF) |
| [`declaracion-ia.md`](declaracion-ia.md) | Todos | Declaración de uso de inteligencia artificial |
| [`english/glossary.md`](english/glossary.md) | Ampliación de Inglés | Glosario técnico bilingüe (43 términos) |
| [`english/executive-summary.md`](english/executive-summary.md) | Ampliación de Inglés | Executive summary para el cliente |
| [`english/demo-script.md`](english/demo-script.md) | Inglés Profesional | Guion del vídeo de demostración (3-5 min) |
| [`english/defense-slides.md`](english/defense-slides.md) | Inglés Profesional | Guion de diapositivas y bloque en inglés |
| [`ipe/lean-canvas.md`](ipe/lean-canvas.md) | IPE II | Lean Canvas del producto |
| [`ipe/dafo.md`](ipe/dafo.md) | IPE II | DAFO |
| [`ipe/competition.md`](ipe/competition.md) | IPE II | Análisis de competencia |
| [`ipe/budget.md`](ipe/budget.md) | IPE II | Presupuesto y precio orientativo |
| [`ipe/project-plan.md`](ipe/project-plan.md) | IPE II | Roles, Gantt, Kanban y registro de contribuciones |
| [`ipe/meeting-minutes-1.md`](ipe/meeting-minutes-1.md) | IPE II | Acta de seguimiento 1 |
| [`ipe/meeting-minutes-2.md`](ipe/meeting-minutes-2.md) | IPE II | Acta de seguimiento 2 |
| [`sge/proceso-proveedores.md`](sge/proceso-proveedores.md) | SGE | Proceso BPMN, modelo y reglas de proveedores TIC |
| [`digitalizacion/informe.md`](digitalizacion/informe.md) | Digitalización | Informe de digitalización y flujo de datos |
| [`sostenibilidad/informe.md`](sostenibilidad/informe.md) | Sostenibilidad | Impacto, ODS y mediciones antes/después |
| [`sostenibilidad/decalogo.md`](sostenibilidad/decalogo.md) | Sostenibilidad | Decálogo de buenas prácticas |

## Generar la memoria en PDF

La memoria está en Markdown para poder versionarla en Git. Para entregarla en PDF:

1. Abrir `docs/memoria/MEMORIA.md` en Visual Studio Code con la extensión *Markdown PDF* y usar **Export (pdf)**, o
2. Ejecutar `npx md-to-pdf docs/memoria/MEMORIA.md` si se prefiere la línea de comandos, o
3. Copiar el contenido en Google Docs / Word y exportar a PDF.

Los diagramas usan Mermaid y se renderizan en GitHub, GitLab y Visual Studio Code con la extensión correspondiente.
