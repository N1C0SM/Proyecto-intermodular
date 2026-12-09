import express from 'express';
import multer from 'multer';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { db, audit, now, resetDatabase } from './db.js';
import { hashPassword, verifyPassword } from './passwords.js';
import { validateCvss, severityFromScore } from '../shared/cvss.js';
import {
  ROLES,
  VULN_STATUSES,
  ASSET_STATUSES,
  ASSET_TYPES,
  ENVIRONMENTS,
  CRITICALITIES,
  PROVIDER_STATUSES,
  USER_STATUSES,
  DATE_FORMATS,
  PAGE_SIZES,
} from '../shared/constants.js';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const app = express();
const PORT = Number(process.env.PORT ?? 4000);
const JWT_SECRET = process.env.VULNFOLLOWUP_SECRET ?? 'vulnfollowup-demo-secret-cambiar-en-produccion';

app.use(express.json({ limit: '6mb' }));
app.use((req, res, next) => {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
  if (req.method === 'OPTIONS') return res.sendStatus(204);
  next();
});

// Compresión gzip de respuestas de texto mayores de 1 KB (mejora de sostenibilidad:
// menos bytes transferidos y menos tiempo de red para los clientes).
app.use((req, res, next) => {
  res.setHeader('Vary', 'Accept-Encoding');
  if (!String(req.headers['accept-encoding'] ?? '').includes('gzip')) return next();
  const send = res.send.bind(res);
  res.send = (body) => {
    if (typeof body === 'string' && body.length > 1024 && !res.getHeader('Content-Encoding')) {
      const compressed = zlib.gzipSync(body);
      res.setHeader('Content-Encoding', 'gzip');
      res.setHeader('Content-Length', compressed.length);
      return send(compressed);
    }
    return send(body);
  };
  next();
});

const upload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: 5 * 1024 * 1024, files: 1 },
  fileFilter: (_req, file, cb) => {
    if (!file.originalname.toLowerCase().endsWith('.json')) {
      return cb(new Error('El fichero debe tener extensión .json'));
    }
    cb(null, true);
  },
});

// ---------------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------------

function fail(res, status, message, extra = {}) {
  return res.status(status).json({ error: message, ...extra });
}

function text(value, max = 255) {
  return String(value ?? '').trim().slice(0, max);
}

function cleanDate(value) {
  const raw = String(value ?? '').trim();
  return raw ? raw.slice(0, 19).replace('T', ' ') : null;
}

function sign(payload) {
  const body = Buffer.from(JSON.stringify(payload)).toString('base64url');
  const signature = crypto.createHmac('sha256', JWT_SECRET).update(body).digest('base64url');
  return `${body}.${signature}`;
}

function verify(token) {
  if (!token || !token.includes('.')) return null;
  const [body, signature] = token.split('.');
  const expected = crypto.createHmac('sha256', JWT_SECRET).update(body).digest('base64url');
  const a = Buffer.from(signature);
  const b = Buffer.from(expected);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
  try {
    const payload = JSON.parse(Buffer.from(body, 'base64url').toString('utf8'));
    if (!payload.sub || !payload.role || !ROLES.includes(payload.role)) return null;
    if (payload.exp && payload.exp < Date.now()) return null;
    return payload;
  } catch {
    return null;
  }
}

function publicUser(row) {
  if (!row) return null;
  const { password: _password, ...safe } = row;
  return { ...safe, active: Boolean(safe.active) };
}

function requireAuth(...roles) {
  return (req, res, next) => {
    const header = req.headers.authorization ?? '';
    const token = header.startsWith('Bearer ') ? header.slice(7) : null;
    const payload = verify(token);
    if (!payload) return fail(res, 401, 'Sesión no válida o caducada. Inicia sesión de nuevo.');
    const user = db.prepare('SELECT * FROM users WHERE id = ? AND active = 1').get(payload.sub);
    if (!user) return fail(res, 401, 'El usuario ya no está disponible.');
    if (roles.length && !roles.includes(user.role)) {
      return fail(res, 403, 'No tienes permisos para realizar esta acción.');
    }
    req.user = publicUser(user);
    next();
  };
}

function assetIdsExist(ids) {
  if (!Array.isArray(ids)) return false;
  const check = db.prepare('SELECT id FROM assets WHERE id = ?');
  return ids.every((id) => Number.isInteger(Number(id)) && Boolean(check.get(Number(id))));
}

function replaceVulnerabilityAssets(vulnerabilityId, ids) {
  db.prepare('DELETE FROM vulnerability_assets WHERE vulnerability_id = ?').run(vulnerabilityId);
  const insert = db.prepare('INSERT INTO vulnerability_assets (vulnerability_id, asset_id) VALUES (?, ?)');
  [...new Set(ids.map(Number))].forEach((assetId) => insert.run(vulnerabilityId, assetId));
}

function getVulnerability(id) {
  const row = db.prepare('SELECT * FROM vulnerabilities WHERE id = ?').get(id);
  if (!row) return null;
  const assets = db.prepare(
    `SELECT a.id, a.name FROM assets a
     JOIN vulnerability_assets va ON va.asset_id = a.id
     WHERE va.vulnerability_id = ? ORDER BY a.name`,
  ).all(id);
  const comments = db.prepare(
    'SELECT id, author, body, created_at FROM comments WHERE vulnerability_id = ? ORDER BY created_at DESC, id DESC',
  ).all(id);
  return { ...row, assetIds: assets.map((a) => a.id), assets, comments };
}

function listVulnerabilities(query = {}) {
  const clauses = [];
  const params = [];
  const search = String(query.search ?? '').trim();
  if (search) {
    clauses.push('(v.identifier LIKE ? OR v.title LIKE ? OR v.description LIKE ?)');
    params.push(`%${search}%`, `%${search}%`, `%${search}%`);
  }
  for (const [key, column] of [['severity', 'v.severity'], ['status', 'v.status'], ['owner', 'v.owner']]) {
    if (query[key]) {
      clauses.push(`${column} = ?`);
      params.push(query[key]);
    }
  }
  if (query.assetId) {
    clauses.push('EXISTS (SELECT 1 FROM vulnerability_assets va WHERE va.vulnerability_id = v.id AND va.asset_id = ?)');
    params.push(Number(query.assetId));
  }
  if (query.minScore !== undefined && query.minScore !== '') {
    clauses.push('v.score >= ?');
    params.push(Number(query.minScore));
  }
  if (query.maxScore !== undefined && query.maxScore !== '') {
    clauses.push('v.score <= ?');
    params.push(Number(query.maxScore));
  }
  const orderBy = {
    score_desc: 'v.score DESC, v.id DESC',
    score_asc: 'v.score ASC, v.id DESC',
    date_desc: 'v.published_date DESC, v.id DESC',
    date_asc: 'v.published_date ASC, v.id DESC',
    id_desc: 'v.id DESC',
  }[query.sort] ?? 'v.score DESC, v.id DESC';

  const where = clauses.length ? `WHERE ${clauses.join(' AND ')}` : '';
  const rows = db.prepare(`SELECT v.* FROM vulnerabilities v ${where} ORDER BY ${orderBy}`).all(...params);
  return rows.map((row) => getVulnerability(row.id));
}

function getAssets() {
  return db.prepare(
    `SELECT a.*,
       (SELECT COUNT(*) FROM vulnerability_assets va WHERE va.asset_id = a.id) AS vulnerabilityCount
     FROM assets a ORDER BY a.id DESC`,
  ).all().map((a) => ({ ...a, vulnerabilityCount: Number(a.vulnerabilityCount) }));
}

function getProviders() {
  const rows = db.prepare(
    `SELECT p.*, COALESCE(GROUP_CONCAT(a.name, ', '), '') AS assetNames
     FROM providers p
     LEFT JOIN provider_assets pa ON pa.provider_id = p.id
     LEFT JOIN assets a ON a.id = pa.asset_id
     GROUP BY p.id ORDER BY p.id DESC`,
  ).all();
  return rows.map((p) => {
    const stats = db.prepare(
      `SELECT
         COUNT(DISTINCT v.id) AS total,
         SUM(CASE WHEN v.status IN ('ABIERTA','PENDIENTE_DE_REMEDIACION') THEN 1 ELSE 0 END) AS pending,
         SUM(CASE WHEN v.severity = 'CRITICA' AND v.status IN ('ABIERTA','PENDIENTE_DE_REMEDIACION') THEN 1 ELSE 0 END) AS criticalPending
       FROM vulnerabilities v
       JOIN vulnerability_assets va ON va.vulnerability_id = v.id
       WHERE va.asset_id IN (SELECT asset_id FROM provider_assets WHERE provider_id = ?)`,
    ).get(p.id);
    return {
      ...p,
      assetIds: db.prepare('SELECT asset_id FROM provider_assets WHERE provider_id = ?').all(p.id).map((r) => r.asset_id),
      vulnerabilityCount: Number(stats.total ?? 0),
      pendingCount: Number(stats.pending ?? 0),
      criticalPendingCount: Number(stats.criticalPending ?? 0),
      overdue: Boolean(p.review_date && p.review_date < new Date().toISOString().slice(0, 10)),
    };
  });
}

function getProviderReport(id) {
  const provider = getProviders().find((p) => p.id === id);
  if (!provider) return null;
  const pendingVulnerabilities = db.prepare(
    `SELECT v.identifier, v.title, v.severity, v.score, v.status, v.owner, v.due_date
     FROM vulnerabilities v
     JOIN vulnerability_assets va ON va.vulnerability_id = v.id
     WHERE va.asset_id IN (SELECT asset_id FROM provider_assets WHERE provider_id = ?)
       AND v.status IN ('ABIERTA','PENDIENTE_DE_REMEDIACION')
     ORDER BY v.score DESC, v.id DESC`,
  ).all(id);
  return {
    ...provider,
    generatedAt: now(),
    atRisk: (provider.criticality === 'CRITICAL' && provider.criticalPendingCount > 0) || provider.overdue,
    pendingVulnerabilities,
  };
}

function validateAsset(body, isCreate = true) {
  const errors = [];
  const name = text(body.name, 150);
  const type = text(body.type, 80);
  const owner = text(body.owner, 120);
  const environment = text(body.environment, 80);
  const status = text(body.status, 40);
  if (!name) errors.push('El nombre del activo es obligatorio.');
  if (!type || !ASSET_TYPES.includes(type)) errors.push('Selecciona un tipo de activo válido.');
  if (!owner) errors.push('El responsable es obligatorio.');
  if (!environment || !ENVIRONMENTS.includes(environment)) errors.push('Selecciona un entorno válido.');
  if (!status || !ASSET_STATUSES.includes(status)) errors.push('Selecciona un estado válido.');
  return { errors, value: { name, type, owner, environment, status } };
}

function validateVulnerability(body, { isImport = false, requireSeverity = true } = {}) {
  const errors = [];
  const identifier = text(body.identifier ?? body.id, 80);
  const title = text(body.title, 255);
  const description = text(body.description, 4000);
  const type = text(body.type, 120) || 'Sin categorizar';
  const source = text(body.source, 120) || 'Interno';
  const publishedDate = cleanDate(body.published_date ?? body.publishedDate);
  const dueDate = cleanDate(body.due_date ?? body.dueDate);
  const owner = text(body.owner, 120);
  const status = text(body.status, 40) || 'ABIERTA';
  const cvss = validateCvss(
    {
      cvssVersion: body.cvss_version ?? body.cvssVersion ?? body.version,
      vector: body.vector,
      score: body.score,
      severity: body.severity,
    },
    { requireSeverity: requireSeverity && Boolean(body.severity) },
  );
  errors.push(...cvss.errors);
  if (!identifier) errors.push('El identificador (CVE o interno) es obligatorio.');
  if (!title) errors.push('El título es obligatorio.');
  if (!isImport && body.description && !description) errors.push('La descripción es demasiado larga.');
  if (!VULN_STATUSES.includes(status)) errors.push('El estado de remediación no es válido.');
  const assetIds = body.assetIds ?? body.afecta_a ?? [];
  if (!Array.isArray(assetIds) || assetIds.length === 0) errors.push('Selecciona al menos un activo afectado.');
  else if (!assetIdsExist(assetIds)) errors.push('Uno de los activos seleccionados no existe.');
  const version = text(body.cvss_version ?? body.cvssVersion ?? body.version, 5);
  return {
    errors,
    value: {
      identifier,
      title,
      description,
      type,
      source,
      published_date: publishedDate,
      due_date: dueDate,
      owner,
      status,
      cvss_version: version,
      vector: text(body.vector, 300),
      score: Number(body.score),
      severity: cvss.severity,
      assetIds: Array.isArray(assetIds) ? [...new Set(assetIds.map(Number))] : [],
    },
  };
}

function validateProvider(body) {
  const errors = [];
  const value = {
    name: text(body.name, 150),
    service: text(body.service, 255),
    criticality: text(body.criticality, 20),
    contract_reference: text(body.contract_reference, 100),
    review_date: cleanDate(body.review_date)?.slice(0, 10) ?? null,
    contact_name: text(body.contact_name, 120),
    contact_email: text(body.contact_email, 160),
    status: text(body.status, 20) || 'ACTIVE',
    assetIds: Array.isArray(body.assetIds) ? body.assetIds.map(Number) : [],
  };
  if (!value.name) errors.push('El nombre del proveedor es obligatorio.');
  if (!value.service) errors.push('El servicio es obligatorio.');
  if (!CRITICALITIES.includes(value.criticality)) errors.push('La criticidad no es válida.');
  if (!PROVIDER_STATUSES.includes(value.status)) errors.push('El estado no es válido.');
  if (value.contact_email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.contact_email)) errors.push('El correo de contacto no es válido.');
  if (value.review_date && !/^\d{4}-\d{2}-\d{2}$/.test(value.review_date)) errors.push('La fecha de revisión debe tener formato AAAA-MM-DD.');
  if (!assetIdsExist(value.assetIds)) errors.push('Uno de los activos seleccionados no existe.');
  return { errors, value };
}

// ---------------------------------------------------------------------------
// Estado del servicio
// ---------------------------------------------------------------------------

app.get('/api/health', (_req, res) => {
  res.json({ status: 'ok', service: 'vulnfollowup-api', version: '1.0.0', timestamp: now() });
});

// ---------------------------------------------------------------------------
// Autenticación
// ---------------------------------------------------------------------------

app.post('/api/auth/login', (req, res) => {
  const email = text(req.body.email).toLowerCase();
  const password = String(req.body.password ?? '');
  const role = text(req.body.role, 20).toUpperCase();
  let user;
  if (email && password) {
    user = db.prepare('SELECT * FROM users WHERE email = ?').get(email);
    if (!user || !verifyPassword(password, user.password)) return fail(res, 401, 'Correo o contraseña incorrectos.');
    if (role && role !== user.role) return fail(res, 401, 'El rol seleccionado no corresponde a ese usuario.');
  } else if (role && ROLES.includes(role)) {
    user = db.prepare('SELECT * FROM users WHERE role = ? AND active = 1 ORDER BY id LIMIT 1').get(role);
  } else {
    return fail(res, 400, 'Introduce el correo y la contraseña o elige un rol de acceso rápido.');
  }
  if (!user || !user.active) return fail(res, 401, 'El usuario está inactivo.');
  db.prepare("UPDATE users SET last_login = datetime('now','localtime') WHERE id = ?").run(user.id);
  audit('LOGIN', 'USUARIO', user.id, 'Inicio de sesión correcto', publicUser(user));
  const safe = publicUser(user);
  res.json({ user: safe, token: sign({ sub: user.id, role: user.role, exp: Date.now() + 8 * 60 * 60 * 1000 }) });
});

app.get('/api/auth/me', requireAuth(), (req, res) => res.json({ user: req.user }));

app.post('/api/auth/logout', requireAuth(), (req, res) => {
  audit('LOGOUT', 'USUARIO', req.user.id, 'Cierre de sesión', req.user);
  res.json({ ok: true });
});

// ---------------------------------------------------------------------------
// Metadatos y configuración
// ---------------------------------------------------------------------------

app.get('/api/meta', requireAuth(), (_req, res) => {
  res.json({
    roles: ROLES,
    vulnerabilityStatuses: VULN_STATUSES,
    assetStatuses: ASSET_STATUSES,
    assetTypes: ASSET_TYPES,
    environments: ENVIRONMENTS,
    criticalities: CRITICALITIES,
    providerStatuses: PROVIDER_STATUSES,
    userStatuses: USER_STATUSES,
    dateFormats: DATE_FORMATS,
    pageSizes: PAGE_SIZES,
  });
});

app.get('/api/settings', requireAuth(), (_req, res) => {
  res.json(db.prepare('SELECT * FROM settings WHERE id = 1').get());
});

app.put('/api/settings', requireAuth('ADMIN'), (req, res) => {
  const organizationName = text(req.body.organization_name, 150);
  const timezone = text(req.body.timezone, 100);
  const dateFormat = text(req.body.date_format, 20);
  const itemsPerPage = Number(req.body.items_per_page);
  if (!organizationName) return fail(res, 400, 'El nombre de la organización es obligatorio.');
  try {
    new Intl.DateTimeFormat('es-ES', { timeZone: timezone });
  } catch {
    return fail(res, 400, 'La zona horaria no es válida.');
  }
  if (!DATE_FORMATS.includes(dateFormat)) return fail(res, 400, 'El formato de fecha no es válido.');
  if (!PAGE_SIZES.includes(itemsPerPage)) return fail(res, 400, 'El tamaño de página no es válido.');
  db.prepare(
    `UPDATE settings SET organization_name = ?, timezone = ?, date_format = ?, items_per_page = ?, updated_at = datetime('now','localtime') WHERE id = 1`,
  ).run(organizationName, timezone, dateFormat, itemsPerPage);
  audit('UPDATE', 'CONFIGURACIÓN', 1, 'Actualización de preferencias', req.user);
  res.json(db.prepare('SELECT * FROM settings WHERE id = 1').get());
});

// ---------------------------------------------------------------------------
// Dashboard
// ---------------------------------------------------------------------------

function dashboardSummary(_req, res) {
  const totals = db.prepare(
    `SELECT
       (SELECT COUNT(*) FROM vulnerabilities) AS vulnerabilities,
       (SELECT COUNT(*) FROM assets) AS assets,
       (SELECT COUNT(*) FROM users) AS users,
       (SELECT COUNT(*) FROM providers) AS providers,
       (SELECT COUNT(*) FROM vulnerabilities WHERE severity = 'CRITICA') AS critical,
       (SELECT COUNT(*) FROM vulnerabilities WHERE status IN ('ABIERTA','PENDIENTE_DE_REMEDIACION')) AS open`,
  ).get();
  const bySeverity = db.prepare(
    `SELECT severity AS name, COUNT(*) AS value FROM vulnerabilities GROUP BY severity ORDER BY
       CASE severity WHEN 'CRITICA' THEN 1 WHEN 'ALTA' THEN 2 WHEN 'MEDIA' THEN 3 WHEN 'BAJA' THEN 4 ELSE 5 END`,
  ).all();
  const byStatus = db.prepare('SELECT status AS name, COUNT(*) AS value FROM vulnerabilities GROUP BY status ORDER BY value DESC').all();
  const byAssetType = db.prepare('SELECT type AS name, COUNT(*) AS value FROM assets GROUP BY type ORDER BY value DESC').all();
  const recentVulnerabilities = db.prepare(
    'SELECT id, identifier, title, severity, score, status, published_date FROM vulnerabilities ORDER BY COALESCE(published_date, created_at) DESC LIMIT 5',
  ).all();
  const recentAssets = db.prepare('SELECT id, name, type, status FROM assets ORDER BY id DESC LIMIT 5').all();
  const providerSummary = db.prepare(
    `SELECT COUNT(*) AS total,
       SUM(CASE WHEN criticality = 'CRITICAL' THEN 1 ELSE 0 END) AS critical,
       SUM(CASE WHEN status = 'ACTIVE' AND review_date IS NOT NULL AND review_date < date('now','localtime') THEN 1 ELSE 0 END) AS overdue
     FROM providers`,
  ).get();
  res.json({
    totals,
    bySeverity,
    byStatus,
    byAssetType,
    recentVulnerabilities,
    recentAssets,
    providerSummary: {
      total: Number(providerSummary.total ?? 0),
      critical: Number(providerSummary.critical ?? 0),
      overdue: Number(providerSummary.overdue ?? 0),
    },
  });
}

app.get('/api/dashboard', requireAuth(), dashboardSummary);
app.get('/api/dashboard/summary', requireAuth(), dashboardSummary);

// ---------------------------------------------------------------------------
// Activos
// ---------------------------------------------------------------------------

app.get('/api/assets', requireAuth(), (req, res) => {
  const assets = getAssets();
  const search = text(req.query.search).toLowerCase();
  const filtered = assets.filter((a) =>
    (!search || `${a.name} ${a.type} ${a.owner}`.toLowerCase().includes(search))
    && (!req.query.type || a.type === req.query.type)
    && (!req.query.status || a.status === req.query.status));
  res.json({
    assets: filtered,
    types: [...new Set(assets.map((a) => a.type))].sort(),
    statuses: [...new Set(assets.map((a) => a.status))].sort(),
    total: assets.length,
  });
});

app.post('/api/assets', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const { errors, value } = validateAsset(req.body);
  if (errors.length) return fail(res, 400, 'Revisa los datos del activo.', { errors });
  const result = db.prepare(
    'INSERT INTO assets (name, type, owner, environment, status) VALUES (?, ?, ?, ?, ?)',
  ).run(value.name, value.type, value.owner, value.environment, value.status);
  audit('CREATE', 'ACTIVO', Number(result.lastInsertRowid), `Alta de ${value.name}`, req.user);
  res.status(201).json(db.prepare('SELECT * FROM assets WHERE id = ?').get(Number(result.lastInsertRowid)));
});

app.put('/api/assets/:id', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const id = Number(req.params.id);
  if (!db.prepare('SELECT id FROM assets WHERE id = ?').get(id)) return fail(res, 404, 'Activo no encontrado.');
  const { errors, value } = validateAsset(req.body, false);
  if (errors.length) return fail(res, 400, 'Revisa los datos del activo.', { errors });
  db.prepare('UPDATE assets SET name = ?, type = ?, owner = ?, environment = ?, status = ?, updated_at = datetime(\'now\',\'localtime\') WHERE id = ?')
    .run(value.name, value.type, value.owner, value.environment, value.status, id);
  audit('UPDATE', 'ACTIVO', id, `Actualización de ${value.name}`, req.user);
  res.json(db.prepare('SELECT * FROM assets WHERE id = ?').get(id));
});

app.delete('/api/assets/:id', requireAuth('ADMIN'), (req, res) => {
  const id = Number(req.params.id);
  const asset = db.prepare('SELECT name FROM assets WHERE id = ?').get(id);
  if (!asset) return fail(res, 404, 'Activo no encontrado.');
  db.exec('BEGIN');
  try {
    db.prepare('DELETE FROM vulnerability_assets WHERE asset_id = ?').run(id);
    db.prepare('DELETE FROM provider_assets WHERE asset_id = ?').run(id);
    db.prepare('DELETE FROM assets WHERE id = ?').run(id);
    audit('DELETE', 'ACTIVO', id, `Eliminación de ${asset.name}`, req.user);
    db.exec('COMMIT');
    res.json({ ok: true });
  } catch (error) {
    db.exec('ROLLBACK');
    fail(res, 500, 'No se pudo eliminar el activo.', { detail: error.message });
  }
});

// ---------------------------------------------------------------------------
// Vulnerabilidades
// ---------------------------------------------------------------------------

app.get('/api/vulnerabilities', requireAuth(), (req, res) => {
  res.json({ vulnerabilities: listVulnerabilities(req.query), total: db.prepare('SELECT COUNT(*) AS count FROM vulnerabilities').get().count });
});

app.get('/api/vulnerabilities/:id', requireAuth(), (req, res) => {
  const vulnerability = getVulnerability(Number(req.params.id));
  if (!vulnerability) return fail(res, 404, 'Vulnerabilidad no encontrada.');
  res.json(vulnerability);
});

app.post('/api/vulnerabilities', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const { errors, value } = validateVulnerability(req.body);
  if (errors.length) return fail(res, 400, 'Revisa los datos de la vulnerabilidad.', { errors });
  if (db.prepare('SELECT id FROM vulnerabilities WHERE identifier = ?').get(value.identifier)) {
    return fail(res, 409, `Ya existe una vulnerabilidad con el identificador ${value.identifier}.`);
  }
  db.exec('BEGIN');
  try {
    const result = db.prepare(
      `INSERT INTO vulnerabilities
        (identifier, title, description, type, source, published_date, cvss_version, vector, score, severity, status, owner, due_date, evidence, version, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 1, datetime('now','localtime'), datetime('now','localtime'))`,
    ).run(value.identifier, value.title, value.description, value.type, value.source, value.published_date, value.cvss_version, value.vector, value.score, value.severity, value.status, value.owner, value.due_date);
    const id = Number(result.lastInsertRowid);
    replaceVulnerabilityAssets(id, value.assetIds);
    audit('CREATE', 'VULNERABILIDAD', id, `Alta de ${value.identifier}`, req.user);
    db.exec('COMMIT');
    res.status(201).json(getVulnerability(id));
  } catch (error) {
    db.exec('ROLLBACK');
    fail(res, 500, 'No se pudo crear la vulnerabilidad.', { detail: error.message });
  }
});

app.put('/api/vulnerabilities/:id', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const id = Number(req.params.id);
  const current = db.prepare('SELECT * FROM vulnerabilities WHERE id = ?').get(id);
  if (!current) return fail(res, 404, 'Vulnerabilidad no encontrada.');
  const expectedVersion = Number(req.body.version ?? current.version);
  if (expectedVersion !== current.version) {
    return fail(res, 409, 'La vulnerabilidad ha sido modificada por otra persona. Recarga los datos antes de guardar.', {
      current: getVulnerability(id),
    });
  }
  const { errors, value } = validateVulnerability(req.body);
  if (errors.length) return fail(res, 400, 'Revisa los datos de la vulnerabilidad.', { errors });
  const duplicate = db.prepare('SELECT id FROM vulnerabilities WHERE identifier = ? AND id <> ?').get(value.identifier, id);
  if (duplicate) return fail(res, 409, `Ya existe una vulnerabilidad con el identificador ${value.identifier}.`);
  db.exec('BEGIN');
  try {
    db.prepare(
      `UPDATE vulnerabilities SET identifier = ?, title = ?, description = ?, type = ?, source = ?, published_date = ?,
        cvss_version = ?, vector = ?, score = ?, severity = ?, status = ?, owner = ?, due_date = ?,
        version = version + 1, updated_at = datetime('now','localtime') WHERE id = ? AND version = ?`,
    ).run(value.identifier, value.title, value.description, value.type, value.source, value.published_date, value.cvss_version, value.vector, value.score, value.severity, value.status, value.owner, value.due_date, id, expectedVersion);
    replaceVulnerabilityAssets(id, value.assetIds);
    audit('UPDATE', 'VULNERABILIDAD', id, `Actualización de ${value.identifier}`, req.user);
    db.exec('COMMIT');
    res.json(getVulnerability(id));
  } catch (error) {
    db.exec('ROLLBACK');
    fail(res, 500, 'No se pudo actualizar la vulnerabilidad.', { detail: error.message });
  }
});

app.patch('/api/vulnerabilities/:id/status', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const id = Number(req.params.id);
  const current = db.prepare('SELECT * FROM vulnerabilities WHERE id = ?').get(id);
  if (!current) return fail(res, 404, 'Vulnerabilidad no encontrada.');
  const status = text(req.body.status, 40);
  if (!VULN_STATUSES.includes(status)) return fail(res, 400, 'El estado de remediación no es válido.');
  const expectedVersion = Number(req.body.version ?? current.version);
  if (expectedVersion !== current.version) {
    return fail(res, 409, 'Otra persona ha actualizado esta vulnerabilidad. Recarga antes de continuar.', {
      current: getVulnerability(id),
    });
  }
  const evidence = text(req.body.evidence ?? current.evidence, 2000);
  const owner = text(req.body.owner ?? current.owner, 120);
  const dueDate = req.body.dueDate !== undefined ? cleanDate(req.body.dueDate) : cleanDate(current.due_date);
  const result = db.prepare(
    `UPDATE vulnerabilities SET status = ?, evidence = ?, owner = ?, due_date = ?, version = version + 1,
      updated_at = datetime('now','localtime') WHERE id = ? AND version = ?`,
  ).run(status, evidence, owner, dueDate, id, expectedVersion);
  if (!result.changes) return fail(res, 409, 'La vulnerabilidad ha cambiado mientras se guardaba.', { current: getVulnerability(id) });
  audit('UPDATE', 'VULNERABILIDAD', id, `Cambio de estado a ${status}`, req.user);
  res.json(getVulnerability(id));
});

app.post('/api/vulnerabilities/:id/assessment', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const id = Number(req.params.id);
  const current = db.prepare('SELECT * FROM vulnerabilities WHERE id = ?').get(id);
  if (!current) return fail(res, 404, 'Vulnerabilidad no encontrada.');

  const expectedVersion = Number(req.body.recordVersion ?? req.body.version ?? current.version);
  if (expectedVersion !== current.version) {
    return fail(res, 409, 'Otra persona ha actualizado esta vulnerabilidad. Recarga antes de continuar.', {
      current: getVulnerability(id),
    });
  }

  const cvssVersion = text(req.body.cvss_version ?? req.body.cvssVersion, 5);
  const vector = text(req.body.vector, 300);
  const score = Number(req.body.score);
  const cvss = validateCvss(
    { cvssVersion, vector, score, severity: req.body.severity },
    { requireSeverity: Boolean(req.body.severity) },
  );
  if (!cvss.valid) return fail(res, 400, 'Revisa la valoración CVSS.', { errors: cvss.errors });

  const result = db.prepare(
    `UPDATE vulnerabilities SET cvss_version = ?, vector = ?, score = ?, severity = ?, version = version + 1,
      updated_at = datetime('now','localtime') WHERE id = ? AND version = ?`,
  ).run(cvssVersion, vector, score, cvss.severity, id, expectedVersion);
  if (!result.changes) {
    return fail(res, 409, 'La vulnerabilidad ha cambiado mientras se guardaba.', { current: getVulnerability(id) });
  }
  audit('UPDATE', 'VULNERABILIDAD', id, `Valoración CVSS actualizada: ${score} (${cvss.severity})`, req.user);
  res.json(getVulnerability(id));
});

app.post('/api/vulnerabilities/:id/comments', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const id = Number(req.params.id);
  if (!db.prepare('SELECT id FROM vulnerabilities WHERE id = ?').get(id)) return fail(res, 404, 'Vulnerabilidad no encontrada.');
  const body = text(req.body.body, 2000);
  if (!body) return fail(res, 400, 'El comentario no puede estar vacío.');
  const result = db.prepare('INSERT INTO comments (vulnerability_id, author, body) VALUES (?, ?, ?)')
    .run(id, req.user.name, body);
  audit('CREATE', 'COMENTARIO', Number(result.lastInsertRowid), `Comentario en vulnerabilidad #${id}`, req.user);
  res.status(201).json(db.prepare('SELECT id, author, body, created_at FROM comments WHERE id = ?').get(Number(result.lastInsertRowid)));
});

app.delete('/api/vulnerabilities/:id', requireAuth('ADMIN'), (req, res) => {
  const id = Number(req.params.id);
  const vulnerability = db.prepare('SELECT identifier FROM vulnerabilities WHERE id = ?').get(id);
  if (!vulnerability) return fail(res, 404, 'Vulnerabilidad no encontrada.');
  db.prepare('DELETE FROM vulnerabilities WHERE id = ?').run(id);
  audit('DELETE', 'VULNERABILIDAD', id, `Eliminación de ${vulnerability.identifier}`, req.user);
  res.json({ ok: true });
});

// ---------------------------------------------------------------------------
// Proveedores TIC
// ---------------------------------------------------------------------------

app.get('/api/providers', requireAuth(), (req, res) => {
  const providers = getProviders();
  const search = text(req.query.search).toLowerCase();
  const filtered = providers.filter((p) =>
    (!search || `${p.name} ${p.service} ${p.contact_name}`.toLowerCase().includes(search))
    && (!req.query.criticality || p.criticality === req.query.criticality));
  res.json({ providers: filtered, total: providers.length });
});

app.get('/api/providers/:id/report', requireAuth(), (req, res) => {
  const report = getProviderReport(Number(req.params.id));
  if (!report) return fail(res, 404, 'Proveedor no encontrado.');
  res.json(report);
});

app.post('/api/providers', requireAuth('ADMIN'), (req, res) => {
  const { errors, value } = validateProvider(req.body);
  if (errors.length) return fail(res, 400, 'Revisa los datos del proveedor.', { errors });
  db.exec('BEGIN');
  try {
    const result = db.prepare(
      `INSERT INTO providers (name, service, criticality, contract_reference, review_date, contact_name, contact_email, status)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)`,
    ).run(value.name, value.service, value.criticality, value.contract_reference, value.review_date, value.contact_name, value.contact_email, value.status);
    const id = Number(result.lastInsertRowid);
    const link = db.prepare('INSERT INTO provider_assets (provider_id, asset_id) VALUES (?, ?)');
    value.assetIds.forEach((assetId) => link.run(id, assetId));
    audit('CREATE', 'PROVEEDOR', id, `Alta de ${value.name}`, req.user);
    db.exec('COMMIT');
    res.status(201).json(getProviders().find((p) => p.id === id));
  } catch (error) {
    db.exec('ROLLBACK');
    fail(res, 500, 'No se pudo crear el proveedor.', { detail: error.message });
  }
});

app.put('/api/providers/:id', requireAuth('ADMIN'), (req, res) => {
  const id = Number(req.params.id);
  if (!db.prepare('SELECT id FROM providers WHERE id = ?').get(id)) return fail(res, 404, 'Proveedor no encontrado.');
  const { errors, value } = validateProvider(req.body);
  if (errors.length) return fail(res, 400, 'Revisa los datos del proveedor.', { errors });
  db.exec('BEGIN');
  try {
    db.prepare(
      `UPDATE providers SET name = ?, service = ?, criticality = ?, contract_reference = ?, review_date = ?,
        contact_name = ?, contact_email = ?, status = ?, updated_at = datetime('now','localtime') WHERE id = ?`,
    ).run(value.name, value.service, value.criticality, value.contract_reference, value.review_date, value.contact_name, value.contact_email, value.status, id);
    db.prepare('DELETE FROM provider_assets WHERE provider_id = ?').run(id);
    const link = db.prepare('INSERT INTO provider_assets (provider_id, asset_id) VALUES (?, ?)');
    value.assetIds.forEach((assetId) => link.run(id, assetId));
    audit('UPDATE', 'PROVEEDOR', id, `Actualización de ${value.name}`, req.user);
    db.exec('COMMIT');
    res.json(getProviders().find((p) => p.id === id));
  } catch (error) {
    db.exec('ROLLBACK');
    fail(res, 500, 'No se pudo actualizar el proveedor.', { detail: error.message });
  }
});

app.delete('/api/providers/:id', requireAuth('ADMIN'), (req, res) => {
  const id = Number(req.params.id);
  const provider = db.prepare('SELECT name FROM providers WHERE id = ?').get(id);
  if (!provider) return fail(res, 404, 'Proveedor no encontrado.');
  db.prepare('DELETE FROM providers WHERE id = ?').run(id);
  audit('DELETE', 'PROVEEDOR', id, `Eliminación de ${provider.name}`, req.user);
  res.json({ ok: true });
});

// ---------------------------------------------------------------------------
// Usuarios
// ---------------------------------------------------------------------------

app.get('/api/users', requireAuth(), (_req, res) => {
  const users = db.prepare('SELECT * FROM users ORDER BY id').all().map(publicUser);
  res.json({ users, total: users.length });
});

app.post('/api/users', requireAuth('ADMIN'), (req, res) => {
  const name = text(req.body.name, 120);
  const email = text(req.body.email, 160).toLowerCase();
  const password = String(req.body.password ?? '');
  const role = text(req.body.role, 20).toUpperCase();
  const active = req.body.active === false ? 0 : 1;
  if (!name || !email || !password) return fail(res, 400, 'Nombre, correo y contraseña son obligatorios.');
  if (!ROLES.includes(role)) return fail(res, 400, 'El rol no es válido.');
  if (db.prepare('SELECT id FROM users WHERE email = ?').get(email)) return fail(res, 409, 'Ya existe un usuario con ese correo.');
  const result = db.prepare('INSERT INTO users (name, email, password, role, avatar, color, active) VALUES (?, ?, ?, ?, ?, ?, ?)')
    .run(name, email, hashPassword(password), role, text(req.body.avatar, 2).toUpperCase() || name.slice(0, 2).toUpperCase(), text(req.body.color, 20) || 'blue', active);
  audit('CREATE', 'USUARIO', Number(result.lastInsertRowid), `Alta de ${name}`, req.user);
  res.status(201).json(publicUser(db.prepare('SELECT * FROM users WHERE id = ?').get(Number(result.lastInsertRowid))));
});

app.put('/api/users/:id', requireAuth('ADMIN'), (req, res) => {
  const id = Number(req.params.id);
  const current = db.prepare('SELECT * FROM users WHERE id = ?').get(id);
  if (!current) return fail(res, 404, 'Usuario no encontrado.');
  const name = text(req.body.name, 120);
  const email = text(req.body.email, 160).toLowerCase();
  const role = text(req.body.role, 20).toUpperCase();
  const active = req.body.active === false ? 0 : 1;
  if (!name || !email) return fail(res, 400, 'El nombre y el correo son obligatorios.');
  if (!ROLES.includes(role)) return fail(res, 400, 'El rol no es válido.');
  if (db.prepare('SELECT id FROM users WHERE email = ? AND id <> ?').get(email, id)) return fail(res, 409, 'Ya existe un usuario con ese correo.');
  if (current.role === 'ADMIN' && (role !== 'ADMIN' || !active) && db.prepare("SELECT COUNT(*) AS c FROM users WHERE role = 'ADMIN' AND active = 1").get().c <= 1) {
    return fail(res, 400, 'Debe existir al menos un administrador activo.');
  }
  const password = String(req.body.password ?? '');
  if (password) {
    db.prepare('UPDATE users SET name = ?, email = ?, role = ?, active = ?, password = ? WHERE id = ?')
      .run(name, email, role, active, hashPassword(password), id);
  } else {
    db.prepare('UPDATE users SET name = ?, email = ?, role = ?, active = ? WHERE id = ?')
      .run(name, email, role, active, id);
  }
  audit('UPDATE', 'USUARIO', id, `Actualización de ${name}`, req.user);
  res.json(publicUser(db.prepare('SELECT * FROM users WHERE id = ?').get(id)));
});

app.delete('/api/users/:id', requireAuth('ADMIN'), (req, res) => {
  const id = Number(req.params.id);
  const user = db.prepare('SELECT * FROM users WHERE id = ?').get(id);
  if (!user) return fail(res, 404, 'Usuario no encontrado.');
  if (user.role === 'ADMIN' && db.prepare("SELECT COUNT(*) AS c FROM users WHERE role = 'ADMIN' AND active = 1").get().c <= 1) {
    return fail(res, 400, 'No se puede eliminar el último administrador activo.');
  }
  db.prepare('DELETE FROM users WHERE id = ?').run(id);
  audit('DELETE', 'USUARIO', id, `Eliminación de ${user.name}`, req.user);
  res.json({ ok: true });
});

// ---------------------------------------------------------------------------
// Importación JSON
// ---------------------------------------------------------------------------

/** Acepta tanto el formato actual como formatos JSON anteriores. */
function normalizeImportedItem(raw, index) {
  const item = { ...raw };
  const rawVersion = String(item.version ?? item.cvss_version ?? '').trim();
  item.cvss_version = /^\d\.\d$/.test(rawVersion) ? rawVersion : rawVersion.replace(/^CVSS\s*/i, '').trim();
  if (item.score === undefined && item.puntuacion !== undefined) item.score = item.puntuacion;
  if (!item.identifier && !item.id) item.identifier = `INT-2026-${String(index + 1).padStart(3, '0')}`;
  if (!item.title) item.title = text(item.caracteristica ?? item.descripcion ?? 'Vulnerabilidad importada', 255);
  if (!item.description) item.description = text(item.descripcion ?? item.caracteristica ?? '', 4000);
  if (!item.severity && item.peligro) {
    const labels = { crítico: 'CRITICA', critico: 'CRITICA', critical: 'CRITICA', alto: 'ALTA', high: 'ALTA', medio: 'MEDIA', medium: 'MEDIA', bajo: 'BAJA', low: 'BAJA' };
    item.severity = labels[String(item.peligro).trim().toLowerCase()] ?? String(item.peligro).toUpperCase();
  }
  if (!item.published_date && item.ano_primer_registro) item.published_date = `${item.ano_primer_registro}-01-01`;
  if (Array.isArray(item.afecta_a) && !item.assetIds) {
    const findAsset = db.prepare('SELECT id FROM assets WHERE LOWER(name) = LOWER(?)');
    item.assetIds = item.afecta_a.map((name) => findAsset.get(text(name, 150))?.id).filter(Boolean);
    if (!item.assetIds.length) item.assetIds = [1];
  }
  return item;
}

app.post('/api/import', requireAuth('ADMIN', 'ANALYST'), (req, res, next) => {
  upload.single('json_file')(req, res, (error) => {
    if (error) return fail(res, 400, error.message);
    next();
  });
}, (req, res) => {
  if (!req.file) return fail(res, 400, 'Selecciona un fichero JSON.');
  let parsed;
  try {
    parsed = JSON.parse(req.file.buffer.toString('utf8'));
  } catch (error) {
    return fail(res, 400, 'El fichero no contiene JSON válido.', { detail: error.message });
  }
  const items = Array.isArray(parsed) ? parsed : parsed?.vulnerabilities;
  if (!Array.isArray(items) || items.length === 0) {
    return fail(res, 400, 'El JSON debe ser un array de vulnerabilidades o un objeto con la clave "vulnerabilities".');
  }

  const errors = [];
  const prepared = [];
  const seen = new Set();
  items.forEach((rawItem, index) => {
    if (!rawItem || typeof rawItem !== 'object' || Array.isArray(rawItem)) {
      errors.push(`Registro ${index + 1}: debe ser un objeto.`);
      return;
    }
    const item = normalizeImportedItem(rawItem, index);
    const { errors: itemErrors, value } = validateVulnerability(item, { isImport: true, requireSeverity: true });
    if (seen.has(value.identifier)) itemErrors.push('Identificador duplicado en el fichero.');
    seen.add(value.identifier);
    if (db.prepare('SELECT id FROM vulnerabilities WHERE identifier = ?').get(value.identifier)) {
      itemErrors.push('El identificador ya existe en la base de datos.');
    }
    if (itemErrors.length) errors.push(`Registro ${index + 1}: ${itemErrors.join(' ')}`);
    else prepared.push(value);
  });
  if (errors.length) return fail(res, 400, 'No se importó ningún registro. Corrige los errores indicados.', { errors });

  db.exec('BEGIN');
  try {
    const insert = db.prepare(
      `INSERT INTO vulnerabilities
        (identifier, title, description, type, source, published_date, cvss_version, vector, score, severity, status, owner, due_date, evidence, version, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 1, datetime('now','localtime'), datetime('now','localtime'))`,
    );
    const link = db.prepare('INSERT INTO vulnerability_assets (vulnerability_id, asset_id) VALUES (?, ?)');
    prepared.forEach((v) => {
      const id = Number(insert.run(v.identifier, v.title, v.description, v.type, v.source, v.published_date, v.cvss_version, v.vector, v.score, v.severity, v.status, v.owner, v.due_date).lastInsertRowid);
      v.assetIds.forEach((assetId) => link.run(id, assetId));
    });
    audit('IMPORT', 'VULNERABILIDAD', 0, `Importación de ${prepared.length} vulnerabilidades desde ${req.file.originalname}`, req.user);
    db.exec('COMMIT');
    res.json({ imported: prepared.length, errors: [] });
  } catch (error) {
    db.exec('ROLLBACK');
    fail(res, 500, 'No se pudo completar la importación; no se guardaron cambios.', { detail: error.message });
  }
});

// ---------------------------------------------------------------------------
// Auditoría
// ---------------------------------------------------------------------------

app.get('/api/audit', requireAuth(), (req, res) => {
  let logs = db.prepare(
    `SELECT a.*, u.name AS user_name FROM audit_log a
     LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC`,
  ).all();
  const search = text(req.query.search).toLowerCase();
  if (search) {
    logs = logs.filter((l) => `${l.user_name ?? ''} ${l.action} ${l.entity_type} ${l.details ?? ''}`.toLowerCase().includes(search));
  }
  if (req.query.entity_type) logs = logs.filter((l) => l.entity_type === req.query.entity_type);
  if (req.query.action) logs = logs.filter((l) => l.action === req.query.action);
  res.json({
    logs,
    total: db.prepare('SELECT COUNT(*) AS count FROM audit_log').get().count,
    entityTypes: [...new Set(logs.map((l) => l.entity_type))].sort(),
    actions: [...new Set(logs.map((l) => l.action))].sort(),
  });
});

// ---------------------------------------------------------------------------
// Informes
// ---------------------------------------------------------------------------

const REPORTS_DIR = path.join(__dirname, 'data', 'reports');
const REPORTS_WORKER = path.join(__dirname, 'reports-worker.js');

app.get('/api/reports/vulnerabilities', requireAuth(), (req, res) => {
  const rows = listVulnerabilities({ status: req.query.status ?? 'ABIERTA' });
  const open = req.query.status ? rows : [
    ...listVulnerabilities({ status: 'ABIERTA' }),
    ...listVulnerabilities({ status: 'PENDIENTE_DE_REMEDIACION' }),
  ];
  if (req.query.format === 'csv') {
    const escape = (value) => `"${String(value ?? '').replaceAll('"', '""')}"`;
    const header = ['ID', 'Identificador', 'Título', ' Estado', 'Severidad', 'Puntuación', 'Responsable', 'Activos', 'Fecha objetivo'];
    const lines = [header.map(escape).join(',')];
    open.forEach((v) => lines.push([
      v.id, v.identifier, v.title, v.status, v.severity, v.score, v.owner,
      v.assets.map((a) => a.name).join(' | '), v.due_date,
    ].map(escape).join(',')));
    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', 'attachment; filename="informe-vulnerabilidades.csv"');
    return res.send(`\uFEFF${lines.join('\r\n')}`);
  }
  res.json({ generatedAt: now(), count: open.length, vulnerabilities: open });
});

app.get('/api/reports/providers', requireAuth(), (_req, res) => {
  const providers = getProviders().map((p) => ({
    id: p.id,
    name: p.name,
    service: p.service,
    criticality: p.criticality,
    status: p.status,
    reviewDate: p.review_date,
    overdue: p.overdue,
    atRisk: (p.criticality === 'CRITICAL' && p.criticalPendingCount > 0) || p.overdue,
    assets: p.assetNames,
    vulnerabilityCount: p.vulnerabilityCount,
    pendingCount: p.pendingCount,
    criticalPendingCount: p.criticalPendingCount,
    pendingVulnerabilities: db.prepare(
      `SELECT v.identifier, v.title, v.severity, v.score, v.status, v.owner, v.due_date
       FROM vulnerabilities v
       JOIN vulnerability_assets va ON va.vulnerability_id = v.id
       WHERE va.asset_id IN (SELECT asset_id FROM provider_assets WHERE provider_id = ?)
         AND v.status IN ('ABIERTA','PENDIENTE_DE_REMEDIACION')
       ORDER BY v.score DESC`,
    ).all(p.id),
  }));
  res.json({ generatedAt: now(), providers });
});

/** Genera un informe mediante un proceso hijo (equivalente a ProcessBuilder). */
app.post('/api/reports/generate', requireAuth('ADMIN', 'ANALYST'), (req, res) => {
  const format = ['csv', 'html'].includes(req.body.format) ? req.body.format : 'csv';
  const filename = `informe-${format}-${Date.now()}.${format}`;
  const output = path.join(REPORTS_DIR, filename);
  const started = Date.now();

  const child = spawn(process.execPath, [REPORTS_WORKER, format, output], {
    env: process.env,
    windowsHide: true,
  });
  let stdout = '';
  let stderr = '';
  const timer = setTimeout(() => {
    child.kill();
    stderr += '\nTiempo de espera agotado (15 s).';
  }, 15000);

  child.stdout.on('data', (chunk) => { stdout += chunk.toString(); });
  child.stderr.on('data', (chunk) => { stderr += chunk.toString(); });
  child.on('error', (error) => {
    clearTimeout(timer);
    return fail(res, 500, 'No se pudo lanzar el proceso de informes.', { detail: error.message });
  });
  child.on('close', (code) => {
    clearTimeout(timer);
    if (code !== 0) {
      return fail(res, 500, 'El proceso de informes terminó con error.', {
        detail: stderr.trim() || `Código de salida ${code}`,
      });
    }
    let summary = {};
    try { summary = JSON.parse(stdout.trim() || '{}'); } catch { /* salida no JSON */ }
    audit(
      'CREATE',
      'INFORME',
      0,
      `Informe ${format.toUpperCase()} generado por proceso hijo (${summary.count ?? 0} registros)`,
      req.user,
    );
    res.json({
      ok: true,
      format,
      file: filename,
      downloadUrl: `/api/reports/generated/${filename}`,
      count: summary.count ?? 0,
      bytes: summary.bytes ?? 0,
      durationMs: Date.now() - started,
      log: stdout.trim(),
    });
  });
});

app.get('/api/reports/generated/:file', requireAuth(), (req, res) => {
  const file = path.basename(req.params.file);
  if (!/^informe-(csv|html)-\d+\.(csv|html)$/.test(file)) {
    return fail(res, 400, 'Nombre de informe no válido.');
  }
  const full = path.join(REPORTS_DIR, file);
  if (!fs.existsSync(full)) return fail(res, 404, 'El informe no existe o ha caducado.');
  res.setHeader('Content-Type', file.endsWith('.csv') ? 'text/csv; charset=utf-8' : 'text/html; charset=utf-8');
  res.setHeader('Content-Disposition', `attachment; filename="${file}"`);
  res.send(fs.readFileSync(full));
});

// ---------------------------------------------------------------------------
// Utilidades de demo/pruebas
// ---------------------------------------------------------------------------

app.post('/api/demo/reset', requireAuth('ADMIN'), (req, res) => {
  resetDatabase();
  audit('IMPORT', 'CONFIGURACIÓN', 0, 'Restablecimiento de datos de demostración', req.user);
  res.json({ ok: true });
});

// ---------------------------------------------------------------------------
// Cliente compilado (producción)
// ---------------------------------------------------------------------------

const distDir = path.resolve(__dirname, '../dist');
if (fs.existsSync(distDir)) {
  app.use(express.static(distDir));
  app.get(/^\/(?!api\/).*/, (_req, res) => res.sendFile(path.join(distDir, 'index.html')));
}

app.use((error, _req, res, _next) => {
  console.error(error);
  if (error instanceof SyntaxError && 'body' in error) return fail(res, 400, 'El cuerpo de la petición no es JSON válido.');
  fail(res, 500, 'Error interno del servidor.');
});

app.listen(PORT, () => {
  console.log(`VulnFollowUp API escuchando en http://localhost:${PORT}`);
});
