import { DatabaseSync } from 'node:sqlite';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import {
  SEED_ASSETS,
  SEED_AUDIT,
  SEED_PROVIDERS,
  SEED_USERS,
  SEED_VULNERABILITIES,
} from './seed-data.js';
import { hashPassword, isPasswordHash } from './passwords.js';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const dataDir = path.join(__dirname, 'data');
fs.mkdirSync(dataDir, { recursive: true });

const dbPath = process.env.VULNFOLLOWUP_DB ?? path.join(dataDir, 'vulnfollowup.db');
export const db = new DatabaseSync(dbPath);

db.exec('PRAGMA foreign_keys = ON');
db.exec('PRAGMA journal_mode = WAL');
db.exec('PRAGMA busy_timeout = 5000');

db.exec(`
  CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('ADMIN','ANALYST','VIEWER')),
    avatar TEXT NOT NULL DEFAULT 'US',
    color TEXT NOT NULL DEFAULT 'blue',
    active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login TEXT
  );

  CREATE TABLE IF NOT EXISTS assets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    type TEXT NOT NULL,
    owner TEXT NOT NULL,
    environment TEXT NOT NULL,
    status TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE TABLE IF NOT EXISTS providers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    service TEXT NOT NULL,
    criticality TEXT NOT NULL,
    contract_reference TEXT,
    review_date TEXT,
    contact_name TEXT,
    contact_email TEXT,
    status TEXT NOT NULL DEFAULT 'ACTIVE',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE TABLE IF NOT EXISTS provider_assets (
    provider_id INTEGER NOT NULL REFERENCES providers(id) ON DELETE CASCADE,
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    PRIMARY KEY (provider_id, asset_id)
  );

  CREATE TABLE IF NOT EXISTS vulnerabilities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    identifier TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    type TEXT NOT NULL DEFAULT '',
    source TEXT NOT NULL DEFAULT '',
    published_date TEXT,
    cvss_version TEXT NOT NULL,
    vector TEXT NOT NULL,
    score REAL NOT NULL,
    severity TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'ABIERTA',
    owner TEXT,
    due_date TEXT,
    evidence TEXT NOT NULL DEFAULT '',
    version INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE TABLE IF NOT EXISTS vulnerability_assets (
    vulnerability_id INTEGER NOT NULL REFERENCES vulnerabilities(id) ON DELETE CASCADE,
    asset_id INTEGER NOT NULL REFERENCES assets(id) ON DELETE CASCADE,
    PRIMARY KEY (vulnerability_id, asset_id)
  );

  CREATE TABLE IF NOT EXISTS comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    vulnerability_id INTEGER NOT NULL REFERENCES vulnerabilities(id) ON DELETE CASCADE,
    author TEXT NOT NULL,
    body TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE TABLE IF NOT EXISTS audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    user_name TEXT,
    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id INTEGER,
    details TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE TABLE IF NOT EXISTS settings (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    organization_name TEXT NOT NULL DEFAULT 'VulnFollowUp Demo',
    timezone TEXT NOT NULL DEFAULT 'Europe/Madrid',
    date_format TEXT NOT NULL DEFAULT 'd/m/Y',
    items_per_page INTEGER NOT NULL DEFAULT 10,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE INDEX IF NOT EXISTS idx_vuln_status ON vulnerabilities(status);
  CREATE INDEX IF NOT EXISTS idx_vuln_severity ON vulnerabilities(severity);
  CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_log(created_at DESC);
`);

export function audit(action, entityType, entityId, details, user) {
  db.prepare(
    `INSERT INTO audit_log (user_id, user_name, action, entity_type, entity_id, details, created_at)
     VALUES (?, ?, ?, ?, ?, ?, datetime('now','localtime'))`,
  ).run(user?.id ?? null, user?.name ?? 'Sistema', action, entityType, entityId ?? null, details ?? '');
}

function seedIfEmpty() {
  const { count } = db.prepare('SELECT COUNT(*) AS count FROM users').get();
  if (count > 0) return;

  db.exec('BEGIN');
  try {
    const insertUser = db.prepare(
      `INSERT INTO users (id, name, email, password, role, avatar, color, active)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)`,
    );
    SEED_USERS.forEach((u) => insertUser.run(u.id, u.name, u.email, hashPassword(u.password), u.role, u.avatar, u.color, u.active));

    const insertAsset = db.prepare(
      `INSERT INTO assets (id, name, type, owner, environment, status, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, '2026-01-01 09:00:00', '2026-01-01 09:00:00')`,
    );
    SEED_ASSETS.forEach((a) => insertAsset.run(a.id, a.name, a.type, a.owner, a.environment, a.status));

    const insertProvider = db.prepare(
      `INSERT INTO providers (id, name, service, criticality, contract_reference, review_date, contact_name, contact_email, status)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
    );
    const insertProviderAsset = db.prepare(
      'INSERT INTO provider_assets (provider_id, asset_id) VALUES (?, ?)',
    );
    SEED_PROVIDERS.forEach((p) => {
      insertProvider.run(p.id, p.name, p.service, p.criticality, p.contract_reference, p.review_date, p.contact_name, p.contact_email, p.status);
      p.assets.forEach((assetId) => insertProviderAsset.run(p.id, assetId));
    });

    const insertVuln = db.prepare(
      `INSERT INTO vulnerabilities
        (id, identifier, title, description, type, source, published_date, cvss_version, vector, score, severity, status, owner, due_date, evidence, version, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 1, '2026-01-01 09:00:00', '2026-01-01 09:00:00')`,
    );
    const insertVulnAsset = db.prepare(
      'INSERT INTO vulnerability_assets (vulnerability_id, asset_id) VALUES (?, ?)',
    );
    SEED_VULNERABILITIES.forEach((v) => {
      insertVuln.run(v.id, v.identifier, v.title, v.description, v.type, v.source, v.published_date, v.cvss_version, v.vector, v.score, v.severity, v.status, v.owner, v.due_date);
      v.assetIds.forEach((assetId) => insertVulnAsset.run(v.id, assetId));
    });

    const insertAudit = db.prepare(
      `INSERT INTO audit_log (user_id, user_name, action, entity_type, entity_id, details, created_at)
       VALUES (?, ?, ?, ?, ?, ?, ?)`,
    );
    SEED_AUDIT.forEach((a) => insertAudit.run(a.user_id, a.user_name, a.action, a.entity_type, a.entity_id, a.details, a.created_at));

    db.prepare('INSERT OR IGNORE INTO settings (id) VALUES (1)').run();
    db.exec('COMMIT');
  } catch (error) {
    db.exec('ROLLBACK');
    throw error;
  }
}

seedIfEmpty();

/**
 * Migra contraseñas antiguas en texto plano a hashes scrypt con salt.
 * Se ejecuta al arrancar para no dejar credenciales legibles en la base de datos.
 */
function migratePlaintextPasswords() {
  const rows = db.prepare('SELECT id, password FROM users').all();
  const update = db.prepare('UPDATE users SET password = ? WHERE id = ?');
  let migrated = 0;
  rows.forEach((row) => {
    if (row.password && !isPasswordHash(row.password)) {
      update.run(hashPassword(row.password), row.id);
      migrated += 1;
    }
  });
  if (migrated > 0) console.log(`[seguridad] ${migrated} contraseñas migradas a hash scrypt.`);
}

migratePlaintextPasswords();

/** Reinicia la base de datos a los datos semilla (útil para pruebas/demo). */
export function resetDatabase() {
  for (const table of ['comments', 'vulnerability_assets', 'provider_assets', 'vulnerabilities', 'providers', 'assets', 'audit_log', 'users', 'settings']) {
    db.exec(`DELETE FROM ${table}`);
  }
  db.exec("DELETE FROM sqlite_sequence WHERE name IN ('users','assets','providers','vulnerabilities','comments','audit_log')");
  seedIfEmpty();
}

export function now() {
  return new Date().toISOString().slice(0, 19).replace('T', ' ');
}
