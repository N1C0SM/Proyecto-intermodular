import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const BASE = process.env.VULNFOLLOWUP_API ?? 'http://localhost:4000';
let token = '';
let passed = 0;
let failed = 0;

function check(name, condition, detail = '') {
  if (condition) {
    passed += 1;
    console.log(`  OK  ${name}`);
  } else {
    failed += 1;
    console.error(`  KO  ${name}${detail ? ` → ${detail}` : ''}`);
  }
}

async function request(endpoint, { method = 'GET', body, auth = true, expect } = {}) {
  const headers = {};
  if (auth && token) headers.Authorization = `Bearer ${token}`;
  let payload = body;
  if (body !== undefined && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }
  const response = await fetch(`${BASE}/api${endpoint}`, { method, headers, body: payload });
  const contentType = response.headers.get('content-type') ?? '';
  const data = contentType.includes('application/json') ? await response.json() : await response.text();
  if (expect !== undefined) check(`${method} ${endpoint} → ${expect}`, response.status === expect, `obtenido ${response.status}: ${JSON.stringify(data).slice(0, 200)}`);
  return { status: response.status, data };
}

const adminToken = async () => {
  const res = await request('/auth/login', { method: 'POST', auth: false, body: { role: 'ADMIN' } });
  token = res.data.token;
  check('login ADMIN devuelve token', Boolean(token));
};

async function main() {
  console.log('→ Comprobando conexión con la API…');
  try {
    await request('/health', { auth: false, expect: 200 });
    await request('/auth/login', { method: 'POST', auth: false, body: { role: 'ADMIN' }, expect: 200 });
  } catch {
    console.error(`No se puede conectar con ${BASE}. Arranca la API con: npm run dev:api`);
    process.exit(1);
  }

  await adminToken();
  await request('/demo/reset', { method: 'POST', expect: 200 });

  console.log('\n1. Autenticación y roles');
  await request('/auth/me', { expect: 200 });
  await request('/auth/me', { auth: false, expect: 401 });
  await request('/auth/login', { method: 'POST', auth: false, body: { email: 'admin@vulnfollowup.com', password: 'malisima' }, expect: 401 });
  const viewerLogin = await request('/auth/login', { method: 'POST', auth: false, body: { role: 'VIEWER' } });
  const viewerToken = viewerLogin.data.token;
  token = viewerToken;
  await request('/assets', { method: 'POST', body: { name: 'No permitido', type: 'API', owner: 'X', environment: 'Producción', status: 'ACTIVO' }, expect: 403 });
  await request('/vulnerabilities', { method: 'POST', body: {}, expect: 403 });
  await adminToken();

  console.log('\n2. Dashboard y datos semilla');
  const dashboard = (await request('/dashboard')).data;
  const dashboardAlias = (await request('/dashboard/summary', { expect: 200 })).data;
  check('alias /dashboard/summary devuelve las mismas métricas', dashboardAlias.totals.vulnerabilities === dashboard.totals.vulnerabilities);
  check('24 vulnerabilidades iniciales', dashboard.totals.vulnerabilities === 24, String(dashboard.totals.vulnerabilities));
  check('8 activos iniciales', dashboard.totals.assets === 8, String(dashboard.totals.assets));
  check('5 proveedores iniciales', dashboard.totals.providers === 5, String(dashboard.totals.providers));
  check('3 vulnerabilidades críticas', dashboard.totals.critical === 3, String(dashboard.totals.critical));
  check('desglose por severidad', dashboard.bySeverity.length >= 4);

  console.log('\n3. Activos');
  const createdAsset = (await request('/assets', { method: 'POST', expect: 201, body: { name: 'Activo de prueba API', type: 'Red', owner: 'QA', environment: 'Pruebas', status: 'ACTIVO' } })).data;
  check('activo creado con id', Boolean(createdAsset.id));
  await request(`/assets/${createdAsset.id}`, { method: 'PUT', expect: 200, body: { name: 'Activo de prueba editado', type: 'Red', owner: 'QA', environment: 'Pruebas', status: 'INACTIVO' } });
  const filteredAssets = (await request('/assets?search=editado')).data;
  check('filtro de activos por búsqueda', filteredAssets.assets.length === 1, String(filteredAssets.assets.length));
  await request(`/assets/${createdAsset.id}`, { method: 'DELETE', expect: 200 });

  console.log('\n4. Vulnerabilidades y validación CVSS');
  const validVuln = {
    identifier: 'TEST-2026-0001', title: 'Prueba de alta', description: 'Descripción de prueba',
    type: 'Otro', source: 'NVD', published_date: '2026-07-01', cvss_version: '3.1',
    vector: 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H', score: 9.8, severity: 'CRITICA',
    status: 'ABIERTA', owner: 'QA', due_date: '2026-08-01', assetIds: [1, 2],
  };
  await request('/vulnerabilities', { method: 'POST', expect: 400, body: { ...validVuln, identifier: 'TEST-BAD-1', vector: 'CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/S:U/C:H/I:H/A:H' } });
  await request('/vulnerabilities', { method: 'POST', expect: 400, body: { ...validVuln, identifier: 'TEST-BAD-2', severity: 'BAJA' } });
  await request('/vulnerabilities', { method: 'POST', expect: 400, body: { ...validVuln, identifier: 'TEST-BAD-3', score: 11 } });
  await request('/vulnerabilities', { method: 'POST', expect: 400, body: { ...validVuln, identifier: 'TEST-BAD-4', assetIds: [] } });
  const createdVuln = (await request('/vulnerabilities', { method: 'POST', expect: 201, body: validVuln })).data;
  check('severidad derivada de la puntuación', createdVuln.severity === 'CRITICA', createdVuln.severity);
  check('activos asociados guardados', createdVuln.assetIds.length === 2, JSON.stringify(createdVuln.assetIds));
  await request(`/vulnerabilities/${createdVuln.id}/status`, { method: 'PATCH', expect: 200, body: { status: 'PENDIENTE_DE_REMEDIACION', evidence: 'Ticket QA-123', version: createdVuln.version } });
  await request(`/vulnerabilities/${createdVuln.id}/comments`, { method: 'POST', expect: 201, body: { body: 'Comentario de prueba' } });
  const detail = (await request(`/vulnerabilities/${createdVuln.id}`)).data;
  check('evidencia de remediación guardada', detail.evidence === 'Ticket QA-123');
  check('comentario guardado', detail.comments.length === 1);
  await request(`/vulnerabilities/${createdVuln.id}/assessment`, { method: 'POST', expect: 400, body: { recordVersion: detail.version, cvss_version: '4.0', vector: 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H', score: 9.1 } });
  const assessed = (await request(`/vulnerabilities/${createdVuln.id}/assessment`, { method: 'POST', expect: 200, body: { recordVersion: detail.version, cvss_version: '4.0', vector: 'CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/S:U/C:N/I:H/A:N', score: 8.1 } })).data;
  check('valoración CVSS actualizada', assessed.cvss_version === '4.0' && assessed.score === 8.1);
  check('severidad recalculada en la valoración', assessed.severity === 'ALTA', assessed.severity);
  check('versión incrementada tras la valoración', assessed.version === detail.version + 1, String(assessed.version));
  const filtered = (await request('/vulnerabilities?severity=ALTA&status=PENDIENTE_DE_REMEDIACION&assetId=1')).data;
  check('filtros combinados de vulnerabilidades', filtered.vulnerabilities.some((v) => v.id === createdVuln.id));
  await request(`/vulnerabilities/${createdVuln.id}`, { method: 'DELETE', expect: 200 });

  console.log('\n5. Proveedores TIC');
  const provider = (await request('/providers', { method: 'POST', expect: 201, body: { name: 'Proveedor QA', service: 'Soporte', criticality: 'HIGH', status: 'ACTIVE', contract_reference: 'QA-1', review_date: '2026-12-31', contact_name: 'Ana', contact_email: 'ana@qa.example', assetIds: [1, 3] } })).data;
  check('proveedor vinculado a activos', provider.assetIds.length === 2);
  check('pendientes calculadas', typeof provider.pendingCount === 'number');
  const report = (await request('/reports/providers')).data;
  check('informe por proveedor incluye QA', report.providers.some((p) => p.name === 'Proveedor QA'));
  const providerReport = (await request(`/providers/${provider.id}/report`, { expect: 200 })).data;
  check('informe individual del proveedor', providerReport.id === provider.id && Array.isArray(providerReport.pendingVulnerabilities));
  check('regla de negocio de riesgo evaluada', typeof providerReport.atRisk === 'boolean');
  await request(`/providers/${provider.id}`, { method: 'DELETE', expect: 200 });

  console.log('\n6. Importación JSON');
  const samplePath = path.join(__dirname, '../public/ejemplo-importacion.json');
  const sample = fs.readFileSync(samplePath);
  const form = new FormData();
  form.append('json_file', new Blob([sample], { type: 'application/json' }), 'ejemplo-importacion.json');
  const imported = await request('/import', { method: 'POST', body: form, expect: 200 });
  check('20 vulnerabilidades importadas', imported.data.imported === 20, JSON.stringify(imported.data));
  const badForm = new FormData();
  badForm.append('json_file', new Blob([JSON.stringify([{ identifier: 'X', score: 99 }])], { type: 'application/json' }), 'mal.json');
  await request('/import', { method: 'POST', body: badForm, expect: 400 });
  const afterBad = (await request('/dashboard')).data;
  check('importación inválida no guarda cambios', afterBad.totals.vulnerabilities === 44, String(afterBad.totals.vulnerabilities));

  console.log('\n7. Auditoría, informes y usuarios');
  const auditData = (await request('/audit?action=IMPORT')).data;
  check('auditoría registra importaciones', auditData.logs.length >= 2, String(auditData.logs.length));
  const csv = (await request('/reports/vulnerabilities?format=csv')).data;
  check('informe CSV generado', typeof csv === 'string' && csv.includes('Identificador'));
  const generated = (await request('/reports/generate', { method: 'POST', expect: 200, body: { format: 'csv' } })).data;
  check('proceso externo genera informe', generated.ok === true && generated.count > 0, JSON.stringify(generated));
  const generatedFile = await request(`/reports/generated/${generated.file}`, { expect: 200 });
  check('informe generado descargable', typeof generatedFile.data === 'string' && generatedFile.data.includes('Identificador'));
  const users = (await request('/users')).data;
  check('8 usuarios iniciales', users.users.length === 8, String(users.users.length));
  check('la API no expone contraseñas', users.users.every((u) => !('password' in u)));
  const user = (await request('/users', { method: 'POST', expect: 201, body: { name: 'Usuario QA', email: 'qa@vulnfollowup.com', password: 'qa123', role: 'VIEWER', active: true } })).data;
  await request(`/users/${user.id}`, { method: 'PUT', expect: 200, body: { ...user, name: 'Usuario QA editado' } });
  await request(`/users/${user.id}`, { method: 'DELETE', expect: 200 });

  console.log('\n8. Configuración');
  await request('/settings', { expect: 200 });
  await request('/settings', { method: 'PUT', expect: 400, body: { organization_name: '', timezone: 'Europe/Madrid', date_format: 'd/m/Y', items_per_page: 10 } });
  await request('/settings', { method: 'PUT', expect: 200, body: { organization_name: 'Entidad Financiera Demo', timezone: 'Europe/Madrid', date_format: 'd/m/Y', items_per_page: 25 } });

  await request('/demo/reset', { method: 'POST', expect: 200 });
  console.log(`\nResultado: ${passed} correctas, ${failed} fallidas`);
  process.exit(failed ? 1 : 0);
}

main().catch((error) => {
  console.error('Error inesperado en las pruebas:', error);
  process.exit(1);
});
