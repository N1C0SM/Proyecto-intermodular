import { severityFromScore } from '../shared/cvss.js';

export const SEED_USERS = [
  { id: 1, name: 'Nicolás San Marcos', email: 'admin@vulnfollowup.com', password: 'admin123', role: 'ADMIN', avatar: 'NS', color: 'purple', active: 1 },
  { id: 2, name: 'María García', email: 'maria@vulnfollowup.com', password: 'analista123', role: 'ANALYST', avatar: 'MG', color: 'pink', active: 1 },
  { id: 3, name: 'Carlos Rodríguez', email: 'analista@vulnfollowup.com', password: 'analista123', role: 'ANALYST', avatar: 'CR', color: 'blue', active: 1 },
  { id: 4, name: 'Laura Martínez', email: 'laura@vulnfollowup.com', password: 'analista123', role: 'ANALYST', avatar: 'LM', color: 'green', active: 1 },
  { id: 5, name: 'Javier López', email: 'javier@vulnfollowup.com', password: 'analista123', role: 'ANALYST', avatar: 'JL', color: 'orange', active: 1 },
  { id: 6, name: 'Ana Fernández', email: 'ana@vulnfollowup.com', password: 'viewer123', role: 'VIEWER', avatar: 'AF', color: 'teal', active: 1 },
  { id: 7, name: 'David Sánchez', email: 'david@vulnfollowup.com', password: 'viewer123', role: 'VIEWER', avatar: 'DS', color: 'indigo', active: 1 },
  { id: 8, name: 'Elena Torres', email: 'viewer@vulnfollowup.com', password: 'viewer123', role: 'VIEWER', avatar: 'ET', color: 'green', active: 1 },
];

export const SEED_ASSETS = [
  { id: 1, name: 'API de pagos', type: 'API', owner: 'Nicolás San Marcos', environment: 'Producción', status: 'ACTIVO' },
  { id: 2, name: 'Servidor de aplicaciones', type: 'Servidor', owner: 'Carlos Rodríguez', environment: 'Producción', status: 'ACTIVO' },
  { id: 3, name: 'Base de datos principal', type: 'Base de datos', owner: 'Laura Martínez', environment: 'Producción', status: 'ACTIVO' },
  { id: 4, name: 'Portal de clientes', type: 'Aplicación web', owner: 'María García', environment: 'Producción', status: 'ACTIVO' },
  { id: 5, name: 'Servidor Linux', type: 'Servidor', owner: 'Javier López', environment: 'Preproducción', status: 'ACTIVO' },
  { id: 6, name: 'Almacenamiento de documentos', type: 'Almacenamiento', owner: 'Ana Fernández', environment: 'Producción', status: 'ACTIVO' },
  { id: 7, name: 'Gateway de pagos', type: 'API', owner: 'Nicolás San Marcos', environment: 'Producción', status: 'PENDIENTE' },
  { id: 8, name: 'Entorno de pruebas', type: 'Aplicación web', owner: 'David Sánchez', environment: 'Desarrollo', status: 'INACTIVO' },
];

export const SEED_PROVIDERS = [
  { id: 1, name: 'CloudNova Iberia', service: 'Infraestructura cloud', criticality: 'CRITICAL', contract_reference: 'CT-2026-011', review_date: '2026-09-15', contact_name: 'Sara Molina', contact_email: 'sara@cloudnova.example', status: 'ACTIVE', assets: [1, 2, 3, 6] },
  { id: 2, name: 'PaySecure Systems', service: 'Pasarela de pagos', criticality: 'CRITICAL', contract_reference: 'CT-2026-018', review_date: '2026-12-20', contact_name: 'Andrés Vidal', contact_email: 'andres@paysecure.example', status: 'ACTIVE', assets: [1, 7] },
  { id: 3, name: 'DataKeep Solutions', service: 'Copias de seguridad', criticality: 'HIGH', contract_reference: 'CT-2026-004', review_date: '2026-08-30', contact_name: 'Lucía Ríos', contact_email: 'lucia@datakeep.example', status: 'ACTIVE', assets: [3, 6] },
  { id: 4, name: 'WebCraft Studio', service: 'Desarrollo y mantenimiento web', criticality: 'MEDIUM', contract_reference: 'CT-2026-022', review_date: '2027-03-10', contact_name: 'Pablo Ruiz', contact_email: 'pablo@webcraft.example', status: 'ACTIVE', assets: [4, 8] },
  { id: 5, name: 'LinuxOps Support', service: 'Soporte de sistemas', criticality: 'LOW', contract_reference: 'CT-2025-044', review_date: '2026-05-12', contact_name: 'Marta Gil', contact_email: 'marta@linuxops.example', status: 'INACTIVE', assets: [5] },
];

const V31 = (c, i, a) => `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:${c}/I:${i}/A:${a}`;
const V40 = (c, i, a) => `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/S:U/C:${c}/I:${i}/A:${a}`;

const RAW_VULNERABILITIES = [
  ['CVE-2026-1001', 'Ejecución remota de código en el gateway de pagos', 'Una petición malformada al endpoint de validación permite ejecutar código arbitrario en el servidor.', 'Ejecución remota de código', 'NVD', '2026-01-12', '3.1', V31('H', 'H', 'H'), 9.8, 'ABIERTA', 'Carlos Rodríguez', '2026-02-20', [1, 7]],
  ['CVE-2026-1002', 'Escalada de privilegios en el servidor de aplicaciones', 'Un usuario autenticado puede elevar sus permisos mediante un token manipulado.', 'Escalada de privilegios', 'NVD', '2026-01-18', '3.1', V31('H', 'H', 'H'), 8.8, 'PENDIENTE_DE_REMEDIACION', 'Carlos Rodríguez', '2026-02-28', [2]],
  ['CVE-2026-1003', 'Inyección SQL en el portal de clientes', 'Los filtros de búsqueda no sanitizan la entrada y permiten consultar datos de otros clientes.', 'Inyección SQL', 'NVD', '2026-02-02', '4.0', V40('H', 'H', 'H'), 9.1, 'ABIERTA', 'María García', '2026-03-10', [4, 3]],
  ['CVE-2026-1004', 'Exposición de credenciales en logs de la API', 'Los registros de la API incluyen cabeceras de autorización en texto plano.', 'Exposición de información', 'INCIDENTE-INTERNO-014', '2026-02-09', '3.1', V31('H', 'N', 'N'), 7.5, 'PENDIENTE_DE_REMEDIACION', 'Nicolás San Marcos', '2026-03-01', [1, 7]],
  ['CVE-2026-1005', 'Denegación de servicio en el servidor Linux', 'Un flood de conexiones agota el pool de hilos del servicio SSH.', 'Denegación de servicio', 'NVD', '2026-02-14', '3.1', V31('N', 'N', 'H'), 7.5, 'RESUELTA', 'Javier López', '2026-03-15', [5]],
  ['CVE-2026-1006', 'Cross-site scripting almacenado en comentarios', 'Un atacante puede almacenar scripts en los comentarios del portal y ejecutarlos en otros navegadores.', 'XSS', 'NVD', '2026-02-21', '4.0', V40('L', 'L', 'N'), 6.1, 'ABIERTA', 'María García', '2026-04-01', [4]],
  ['CVE-2026-1007', 'Configuración insegura del almacenamiento de documentos', 'El bucket permite lista pública de objetos sin autenticación.', 'Configuración insegura', 'NVD', '2026-03-03', '3.1', V31('H', 'N', 'N'), 7.5, 'CERRADA', 'Ana Fernández', '2026-03-20', [6]],
  ['CVE-2026-1008', 'Verificación de integridad insuficiente en actualizaciones', 'El proceso de actualización no verifica la firma de los paquetes descargados.', 'Integridad insuficiente', 'NVD', '2026-03-07', '4.0', V40('N', 'H', 'N'), 8.1, 'PENDIENTE_DE_REMEDIACION', 'Javier López', '2026-04-15', [2, 5]],
  ['CVE-2026-1009', 'Token de sesión con caducidad excesiva', 'Los tokens de sesión permanecen válidos durante 30 días sin renovación.', 'Gestión de sesiones', 'INCIDENTE-INTERNO-021', '2026-03-12', '3.1', V31('L', 'L', 'N'), 5.4, 'ABIERTA', 'María García', '2026-05-01', [4]],
  ['CVE-2026-1010', 'Falta de cifrado en transmisiones internas', 'La comunicación entre la API y la base de datos viaja sin TLS en el entorno de pruebas.', 'Cifrado insuficiente', 'NVD', '2026-03-19', '3.1', V31('H', 'N', 'N'), 7.5, 'RESUELTA', 'Laura Martínez', '2026-04-10', [3, 8]],
  ['CVE-2026-1011', 'Deserialización insegura en el servicio de informes', 'El generador de informes deserializa objetos procedentes de ficheros subidos.', 'Deserialización insegura', 'NVD', '2026-03-25', '4.0', V40('H', 'H', 'H'), 9.4, 'ABIERTA', 'Carlos Rodríguez', '2026-04-05', [2]],
  ['CVE-2026-1012', 'Control de acceso incorrecto en el panel de administración', 'Un analista puede acceder a la configuración general sin permisos de administrador.', 'Control de acceso', 'INCIDENTE-INTERNO-025', '2026-04-02', '3.1', V31('H', 'H', 'N'), 8.2, 'PENDIENTE_DE_REMEDIACION', 'Nicolás San Marcos', '2026-04-30', [4]],
  ['CVE-2026-1013', 'Dependencia vulnerable en la librería de parseo JSON', 'La versión instalada permite un consumo excesivo de memoria con documentos anidados.', 'Dependencia vulnerable', 'NVD', '2026-04-08', '3.1', V31('N', 'N', 'L'), 5.3, 'ABIERTA', 'Carlos Rodríguez', '2026-05-20', [1, 2]],
  ['CVE-2026-1014', 'Divulgación de rutas internas en mensajes de error', 'Los errores 500 devuelven trazas con rutas absolutas del servidor.', 'Exposición de información', 'NVD', '2026-04-11', '4.0', V40('L', 'N', 'N'), 4.8, 'CERRADA', 'Javier López', '2026-04-25', [2]],
  ['CVE-2026-1015', 'Subida de ficheros sin validación de tipo en el importador', 'El importador acepta ficheros con extensión .json que contienen otros formatos.', 'Subida sin restricción', 'NVD', '2026-04-17', '3.1', V31('L', 'L', 'N'), 5.4, 'PENDIENTE_DE_REMEDIACION', 'Ana Fernández', '2026-05-30', [4, 8]],
  ['CVE-2026-1016', 'Protección CSRF ausente en el formulario de importación', 'La importación JSON no valida el token de sesión, permitiendo cargas no deseadas.', 'CSRF', 'INCIDENTE-INTERNO-029', '2026-04-22', '3.1', V31('N', 'L', 'N'), 4.3, 'RESUELTA', 'Nicolás San Marcos', '2026-05-05', [4]],
  ['CVE-2026-1017', 'Política de contraseñas débil en usuarios de demostración', 'Las cuentas de prueba usan contraseñas previsibles y no fuerzan el cambio.', 'Autenticación débil', 'NVD', '2026-05-03', '4.0', V40('H', 'N', 'N'), 6.5, 'ABIERTA', 'Nicolás San Marcos', '2026-06-01', [4]],
  ['CVE-2026-1018', 'Cabeceras de seguridad HTTP incompletas', 'Faltan cabeceras CSP y X-Content-Type-Options en las respuestas del portal.', 'Configuración insegura', 'NVD', '2026-05-09', '3.1', V31('L', 'L', 'N'), 5.4, 'PENDIENTE_DE_REMEDIACION', 'María García', '2026-06-15', [4]],
  ['CVE-2026-1019', 'Correlación de identificadores predecibles en la API', 'Los identificadores de solicitud son secuenciales y permiten enumerar operaciones.', 'Exposición de información', 'NVD', '2026-05-14', '3.1', V31('L', 'N', 'N'), 3.7, 'CERRADA', 'Carlos Rodríguez', '2026-05-28', [1]],
  ['CVE-2026-1020', 'Logs de auditoría sin firma', 'Las entradas de auditoría pueden modificarse sin dejar rastro de la alteración.', 'Integridad insuficiente', 'INCIDENTE-INTERNO-033', '2026-05-20', '4.0', V40('N', 'L', 'N'), 4.0, 'ABIERTA', 'Laura Martínez', '2026-06-30', [3]],
  ['CVE-2026-1021', 'Tiempo de espera insuficiente en el gateway de pagos', 'Las solicitudes largas bloquean el hilo del gateway durante varios minutos.', 'Denegación de servicio', 'NVD', '2026-05-26', '3.1', V31('N', 'N', 'L'), 3.7, 'RESUELTA', 'Nicolás San Marcos', '2026-06-10', [7]],
  ['CVE-2026-1022', 'Permisos excesivos en la cuenta de servicio de copias', 'La cuenta de copias tiene acceso de escritura sobre producción.', 'Control de acceso', 'NVD', '2026-06-01', '3.1', V31('L', 'L', 'N'), 5.4, 'PENDIENTE_DE_REMEDIACION', 'Laura Martínez', '2026-07-01', [3, 6]],
  ['CVE-2026-1023', 'Versión obsoleta del servidor web en el entorno de pruebas', 'El servidor no recibe parches de seguridad desde hace más de un año.', 'Software obsoleto', 'NVD', '2026-06-06', '3.1', V31('L', 'N', 'N'), 3.1, 'ABIERTA', 'David Sánchez', '2026-07-15', [8]],
  ['CVE-2026-1024', 'Mensaje de error informativo sin riesgo técnico', 'Una cabecera informativa expone únicamente el nombre del producto.', 'Informativo', 'INCIDENTE-INTERNO-037', '2026-06-10', '3.1', V31('N', 'N', 'N'), 0, 'CERRADA', 'Elena Torres', '2026-06-20', [5]],
];

export const SEED_VULNERABILITIES = RAW_VULNERABILITIES.map((row, index) => ({
  id: index + 1,
  identifier: row[0],
  title: row[1],
  description: row[2],
  type: row[3],
  source: row[4],
  published_date: row[5],
  cvss_version: row[6],
  vector: row[7],
  score: row[8],
  severity: severityFromScore(row[8]),
  status: row[9],
  owner: row[10],
  due_date: row[11],
  assetIds: row[12],
}));

export const SEED_AUDIT = [
  { user_id: 1, user_name: 'Nicolás San Marcos', action: 'CREATE', entity_type: 'VULNERABILIDAD', entity_id: 1, details: 'Alta de CVE-2026-1001', created_at: '2026-06-12 09:14:00' },
  { user_id: 3, user_name: 'Carlos Rodríguez', action: 'UPDATE', entity_type: 'VULNERABILIDAD', entity_id: 2, details: 'Cambio de estado a PENDIENTE_DE_REMEDIACION', created_at: '2026-06-12 10:32:00' },
  { user_id: 1, user_name: 'Nicolás San Marcos', action: 'CREATE', entity_type: 'PROVEEDOR', entity_id: 2, details: 'Alta de PaySecure Systems', created_at: '2026-06-11 16:05:00' },
  { user_id: 4, user_name: 'Laura Martínez', action: 'UPDATE', entity_type: 'VULNERABILIDAD', entity_id: 10, details: 'Cambio de estado a RESUELTA', created_at: '2026-06-10 12:48:00' },
  { user_id: 3, user_name: 'Carlos Rodríguez', action: 'LOGIN', entity_type: 'USUARIO', entity_id: 3, details: 'Inicio de sesión correcto', created_at: '2026-06-10 08:01:00' },
  { user_id: 8, user_name: 'Elena Torres', action: 'LOGIN', entity_type: 'USUARIO', entity_id: 8, details: 'Inicio de sesión correcto', created_at: '2026-06-09 17:22:00' },
  { user_id: 6, user_name: 'Ana Fernández', action: 'UPDATE', entity_type: 'ACTIVO', entity_id: 6, details: 'Actualización de configuración', created_at: '2026-06-08 11:37:00' },
  { user_id: 1, user_name: 'Nicolás San Marcos', action: 'IMPORT', entity_type: 'VULNERABILIDAD', entity_id: 0, details: 'Importación inicial de 24 vulnerabilidades', created_at: '2026-06-01 09:00:00' },
];
