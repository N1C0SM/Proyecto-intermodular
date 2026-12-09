# Informe de digitalización · VulnFollowUp en el sector financiero

## 1. Resumen ejecutivo

El sector financiero está inmerso en una transformación digital acelerada: banca abierta, pagos inmediatos, servicios cloud y una cadena de proveedores TIC cada vez más compleja. DORA (Reglamento UE 2022/2554) responde a ese contexto y exige a las entidades conocer y gestionar su riesgo tecnológico, incluidas las dependencias de terceros.

VulnFollowUp es una herramienta de gestión defensiva que convierte información dispersa en un registro trazable de activos, vulnerabilidades y proveedores. No sustituye a un escáner ni certifica el cumplimiento, pero aporta las evidencias que un cliente financiero necesita para tomar decisiones.

## 2. El sector y su grado de digitalización

- **Alta digitalización:** canales móviles, APIs, cloud, analítica y automatización de procesos.
- **Presión regulatoria:** DORA, protección de datos (RGPD) y normativa de ciberseguridad.
- **Dependencia de terceros:** pagos, infraestructura, backup, desarrollo y soporte.
- **Riesgo operativo:** una interrupción de un proveedor crítico puede afectar a miles de clientes.

La digitalización no es solo tecnología: cambia procesos, roles y la forma de demostrar control ante supervisores y clientes.

## 3. Tecnologías habilitadoras presentes

| Tecnología | Papel en VulnFollowUp |
| --- | --- |
| Cloud | Despliegue de la API y la SPA |
| APIs REST | Comunicación entre cliente y servidor |
| Ciberseguridad | Autenticación, roles, hash de contraseñas, validación |
| Analítica de datos | Dashboard por severidad, estado y proveedor |
| Automatización | Importación JSON, informes y proceso hijo |
| IA (futuro) | Clasificación asistida de vulnerabilidades, siempre con revisión humana |

## 4. Flujo de datos

```mermaid
flowchart LR
  A[Analista] -->|alta/edición| B[SPA React]
  B -->|HTTPS / JSON| C[API REST]
  C --> D[(SQLite)]
  C --> E[Auditoría]
  C --> F[Proceso hijo de informes]
  F --> G[CSV / HTML]
  D --> H[Dashboard]
  G --> I[Comité de riesgos]
  H --> I
  I -->|decisiones| A
```

### Qué datos se generan

- Inventario de activos y su criticidad.
- Vulnerabilidades con CVSS, estado, responsable y fechas.
- Evidencias y comentarios de remediación.
- Proveedores TIC, contratos y revisiones.
- Trazas de auditoría e informes.

### Dónde se almacenan

- SQLite en el servidor, con WAL y claves foráneas.
- Informes en `server/data/reports/`.
- Token de sesión en el navegador (demo).

### Quién los consulta

- ADMIN: configuración, usuarios y proveedores.
- ANALYST: gestión técnica y remediación.
- VIEWER y cliente: consulta de evidencias e informes.

### Cómo se convierten en información

El dashboard agrega por severidad y estado; el informe por proveedor prioriza las pendientes críticas; la auditoría reconstruye quién hizo qué y cuándo.

## 5. Diagnóstico de madurez digital

| Dimensión | Antes | Después |
| --- | --- | --- |
| Inventario de activos | Hojas de cálculo dispersas | Registro único con responsable y entorno |
| Priorización | Criterio informal | CVSS Base validado y severidad calculada |
| Remediación | Correos y notas | Estado, responsable, fecha y evidencia |
| Proveedores TIC | Lista estática | Registro vinculado a activos y regla de riesgo |
| Reporting | Manual y lento | CSV/JSON/HTML en segundos |
| Auditoría | Sin trazabilidad | Log de acciones y accesos |

## 6. Hoja de ruta

### Corto plazo (0-3 meses)

1. Desplegar la plataforma en un entorno controlado con HTTPS.
2. Cargar el inventario real de activos y proveedores.
3. Definir responsables y fechas objetivo por severidad.

### Medio plazo (3-9 meses)

1. Automatizar la importación desde fuentes públicas (NVD) con revisión humana.
2. Añadir cuadros de mando por proveedor y por área.
3. Integrar alertas y notificaciones de vencimientos.

### Largo plazo (9-18 meses)

1. Evaluar el uso responsable de IA para clasificar y agrupar vulnerabilidades.
2. Integrar con el gestor de tickets y el CMDB.
3. Ampliar a una app móvil para consulta y cambios limitados.

## 7. Riesgos y aspectos éticos

| Riesgo | Medida |
| --- | --- |
| Exposición de datos sensibles | Roles, mínimo privilegio, HTTPS y revisión de accesos |
| Dependencia de un proveedor cloud | Plan de continuidad y copias de seguridad |
| Sesgos o errores de IA | Revisión humana obligatoria y trazabilidad |
| Falsa sensación de cumplimiento | La herramienta aporta evidencias, no certifica DORA |
| Uso de datos personales | Datos sintéticos en la demo y minimización en producción |

## 8. Conclusión

VulnFollowUp aporta valor en el punto exacto donde la digitalización financiera crea fricción: la necesidad de demostrar control sobre activos, vulnerabilidades y proveedores. Su enfoque ligero permite empezar en semanas, generar evidencias desde el primer día y crecer después hacia integraciones y automatización.
