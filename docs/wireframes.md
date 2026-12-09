# Wireframes, guía de estilo y accesibilidad

## 1. Principios de diseño

1. **Prioridad visual**: la severidad y el estado se leen antes que el detalle.
2. **Menos clics**: filtros y acciones principales en la misma pantalla.
3. **Consistencia**: mismos componentes (`PageHeader`, `StatCard`, `Badge`, `Modal`, `Field`) en todas las páginas.
4. **Accesibilidad**: foco visible, etiquetas asociadas, contraste y navegación por teclado.
5. **Responsive**: barra lateral colapsable y tablas con desplazamiento horizontal.

## 2. Wireframes

### 2.1 Acceso

```text
┌───────────────────────────────┬──────────────────────────────────────┐
│  Escudo · VulnFollowUp        │  Iniciar sesión                      │
│  "Ten bajo control cada       │  ┌────────┬────────┬────────┐       │
│   vulnerabilidad"             │  │ Admin  │Analista│ Viewer │       │
│  ✓ Priorización CVSS          │  └────────┴────────┴────────┘       │
│  ✓ Remediación con evidencia  │  Correo  [____________________]     │
│  ✓ Proveedores TIC            │  Clave   [________________] 👁       │
│                               │  Perfil  [Administrador ▼]          │
│  Entorno de demostración     │  [ Entrar en la plataforma → ]      │
└───────────────────────────────┴──────────────────────────────────────┘
```

### 2.2 Dashboard

```text
┌────────────┬─────────────────────────────────────────────────────────┐
│ Sidebar    │ Inicio / Dashboard                        ● Datos SQLite │
│ Dashboard  │ Dashboard                                               │
│ Vulns.     │ ┌─────────┬─────────┬─────────┬─────────┐              │
│ Activos    │ │ Total   │ Críticas │ Activos │Proveedores│              │
│ Proveed.   │ └─────────┴─────────┴─────────┴─────────┘              │
│ Importar   │ ┌──────────────────────┬──────────────────────┐        │
│ Usuarios   │ │ Donut severidad      │ Barras estado        │        │
│ Auditoría  │ └──────────────────────┴──────────────────────┘        │
│ Config.    │ ┌──────────────────────┬──────────────────────┐        │
│            │ │ Vulnerabilidades rec.│ Activos recientes    │        │
│ [Usuario]  │ └──────────────────────┴──────────────────────┘        │
└────────────┴─────────────────────────────────────────────────────────┘
```

### 2.3 Listado de vulnerabilidades

```text
┌──────────────────────────────────────────────────────────────────────┐
│ Vulnerabilidades               [CSV] [JSON] [HTML] [+ Nueva]         │
│ ┌ Total ┬ Críticas ┬ Altas ┬ Medias ┬ Bajas ┐                        │
│ │  24   │    3    │   4   │   6   │   5   │                        │
│ └───────┴─────────┴───────┴───────┴───────┘                        │
│ Filtros: [Buscar] [Severidad] [Estado] [Activo] [Resp.] [Min] [Max] │
│ ┌──────────┬────────────────┬──────────┬────────┬────────┬────────┐ │
│ │ CVE      │ Título/activos │ Severidad│ Estado │ Fecha  │Acciones│ │
│ │CVE-...001│ RCE gateway    │ Crítica  │Abierta │12/01/26│ 👁 ✎ 🗑 │ │
│ └──────────┴────────────────┴──────────┴────────┴────────┴────────┘ │
│ Página 1 de 3 · 24 registros          [Por página 10 ▼] [<] [>]     │
└──────────────────────────────────────────────────────────────────────┘
```

### 2.4 Detalle + remediación

```text
┌──────────────────────────────────────────────────────────────────────┐
│ CVE-2026-1001 · RCE en gateway                                  [X] │
│ [Crítica] [Abierta] [CVSS 9.8]                                      │
│ Descripción ────────────────────────────  Remediación ───────────── │
│ Texto del riesgo…                         Estado   [Abierta ▼]     │
│ Datos CVSS                                Resp.    [Carlos R.]     │
│ Versión 3.1 · 9.8 · Crítica               Objetivo [20/02/26]      │
│ Vector CVSS:3.1/...                       Evidencia [Ticket…]      │
│ Activos afectados: [API pagos] [Gateway]  [Guardar remediación]     │
│ Comentarios…                              Versión del registro: 2   │
└──────────────────────────────────────────────────────────────────────┘
```

### 2.5 Proveedores TIC

```text
┌──────────────────────────────────────────────────────────────────────┐
│ Proveedores TIC                    [Informe por proveedor] [+ Nuevo] │
│ ┌ Proveedor ┬ Servicio ┬ Criticidad ┬ Activos ┬ Pend. ┬ Revisión ┬ …┐│
│ │CloudNova  │ Cloud    │ Crítica    │ API…    │  4    │15/09/26  │📊││
│ │PaySecure  │ Pagos    │ Crítica    │ Gateway │  2    │20/12/26  │📊││
│ └───────────┴──────────┴────────────┴─────────┴───────┴───────────┘│
└──────────────────────────────────────────────────────────────────────┘
```

## 3. Guía de estilo

### Paleta

| Token | Valor | Uso |
| --- | --- | --- |
| `--purple` | `#5015e8` | Acción principal, marca |
| `--purple-dark` | `#3d0fb8` | Hover |
| `--purple-light` | `#f0eaff` | Fondos suaves |
| `--text` | `#111827` | Texto principal |
| `--muted` | `#64748b` | Texto secundario |
| `--border` | `#e3e7ef` | Bordes |
| `--bg` | `#f6f7fb` | Fondo |
| `--critical` | `#ef4444` | Crítica |
| `--high` | `#fb923c` | Alta |
| `--medium` | `#eab308` | Media |
| `--low` | `#22c55e` | Baja |

### Tipografía y espaciado

- Fuente: **Inter** (400, 500, 600, 700, 800), con `system-ui` como respaldo.
- Títulos: 27 px (h1), 17 px (h2), 14 px (h3).
- Cuerpo: 14 px / 1,5.
- Radios: 14 px (paneles), 9 px (botones), 8 px (inputs).
- Sombra: `0 10px 30px rgba(15,23,42,.06)`.

### Componentes

| Componente | Uso |
| --- | --- |
| `PageHeader` | Título, subtítulo, migas y acciones |
| `StatCard` | KPI con icono y tono |
| `Badge` / `SeverityBadge` / `StatusBadge` | Estado semántico con color y punto |
| `Modal` | Formularios y detalle |
| `Field` | Etiqueta, ayuda y error |
| `Pagination` | Tamaño de página y navegación |
| `EmptyState` | Lista vacía |
| `Alert` | Error, éxito, aviso |

## 4. Accesibilidad (WCAG 2.1 AA)

- `:focus-visible` con contorno de 3 px y contraste suficiente.
- Etiquetas `<label>` asociadas a inputs y `aria-label` en botones icónicos.
- `role="dialog"`, `aria-modal` y cierre con botón en modales.
- `role="alert"` en mensajes de error.
- Navegación por teclado en tablas, formularios y modales.
- Contraste de texto principal `#111827` sobre `#f6f7fb` > 7:1.
- No se transmite información solo por color: los badges incluyen texto.
- Tablas con `table-scroll` para móvil sin romper el layout.

### Mejoras pendientes

- Trampa de foco completa dentro del modal.
- `aria-live` en la paginación.
- Revisión con axe DevTools y prueba con lector de pantalla.
