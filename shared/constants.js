export const ROLES = ['ADMIN', 'ANALYST', 'VIEWER'];

export const ROLE_LABELS = {
  ADMIN: 'Administrador',
  ANALYST: 'Analista de seguridad',
  VIEWER: 'Visualizador',
};

export const VULN_STATUSES = [
  'ABIERTA',
  'PENDIENTE_DE_REMEDIACION',
  'RESUELTA',
  'CERRADA',
];

export const VULN_STATUS_LABELS = {
  ABIERTA: 'Abierta',
  PENDIENTE_DE_REMEDIACION: 'Pendiente de remediación',
  RESUELTA: 'Resuelta',
  CERRADA: 'Cerrada',
};

export const VULN_TYPES = [
  'Ejecución remota de código', 'Inyección SQL', 'XSS', 'Escalada de privilegios',
  'Exposición de información', 'Denegación de servicio', 'Control de acceso',
  'Configuración insegura', 'Dependencia vulnerable', 'Autenticación débil',
  'Integridad insuficiente', 'Gestión de sesiones', 'Subida sin restricción', 'CSRF',
  'Software obsoleto', 'Informativo', 'Otro',
];

export const SEVERITIES = ['NINGUNA', 'BAJA', 'MEDIA', 'ALTA', 'CRITICA'];

export const SEVERITY_LABELS = {
  NINGUNA: 'Ninguna',
  BAJA: 'Baja',
  MEDIA: 'Media',
  ALTA: 'Alta',
  CRITICA: 'Crítica',
};

export const ASSET_STATUSES = ['ACTIVO', 'INACTIVO', 'PENDIENTE'];

export const ASSET_STATUS_LABELS = {
  ACTIVO: 'Activo',
  INACTIVO: 'Inactivo',
  PENDIENTE: 'Pendiente',
};

export const ASSET_TYPES = [
  'API',
  'Aplicación web',
  'Base de datos',
  'Servidor',
  'Almacenamiento',
  'Red',
  'Dispositivo',
  'Otro',
];

export const ENVIRONMENTS = ['Producción', 'Preproducción', 'Desarrollo', 'Pruebas'];

export const CRITICALITIES = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];

export const CRITICALITY_LABELS = {
  LOW: 'Baja',
  MEDIUM: 'Media',
  HIGH: 'Alta',
  CRITICAL: 'Crítica',
};

export const PROVIDER_STATUSES = ['ACTIVE', 'INACTIVE'];

export const PROVIDER_STATUS_LABELS = {
  ACTIVE: 'Activo',
  INACTIVE: 'Inactivo',
};

export const USER_STATUSES = ['ACTIVE', 'INACTIVE'];

export const USER_STATUS_LABELS = {
  ACTIVE: 'Activo',
  INACTIVE: 'Inactivo',
};

export const DATE_FORMATS = ['d/m/Y', 'Y-m-d', 'm/d/Y'];
export const PAGE_SIZES = [10, 25, 50, 100];

export const OPEN_STATUSES = ['ABIERTA', 'PENDIENTE_DE_REMEDIACION'];
