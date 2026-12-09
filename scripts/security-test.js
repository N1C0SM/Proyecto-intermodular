import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { DatabaseSync } from 'node:sqlite';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const BASE = process.env.VULNFOLLOWUP_API ?? 'http://localhost:4000';
const dbPath = process.env.VULNFOLLOWUP_DB ?? path.join(__dirname, '../server/data/vulnfollowup.db');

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

async function login(email, password) {
  const response = await fetch(`${BASE}/api/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password }),
  });
  return { status: response.status, data: await response.json().catch(() => ({})) };
}

async function main() {
  console.log('→ Comprobando seguridad de credenciales…');

  const db = new DatabaseSync(dbPath);
  const users = db.prepare('SELECT id, email, password FROM users').all();
  db.close();

  check('la base de datos contiene usuarios', users.length > 0);
  check('todas las contraseñas usan hash scrypt', users.every((u) => /^scrypt\$[0-9a-f]+\$[0-9a-f]+$/.test(u.password)));
  check('ninguna contraseña es texto plano', users.every((u) => !['admin123', 'analista123', 'viewer123'].includes(u.password)));

  const ok = await login('admin@vulnfollowup.com', 'admin123');
  check('login con contraseña correcta', ok.status === 200 && Boolean(ok.data.token));
  const bad = await login('admin@vulnfollowup.com', 'incorrecta');
  check('login con contraseña incorrecta devuelve 401', bad.status === 401);

  const me = await fetch(`${BASE}/api/users`, { headers: { Authorization: `Bearer ${ok.data.token}` } });
  const payload = await me.json();
  check('la API no devuelve el campo password', payload.users.every((u) => !('password' in u)));

  console.log(`\nResultado: ${passed} correctas, ${failed} fallidas`);
  process.exit(failed ? 1 : 0);
}

main().catch((error) => {
  console.error('Error inesperado en las pruebas de seguridad:', error);
  process.exit(1);
});
