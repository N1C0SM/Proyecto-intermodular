/**
 * Medición reproducible del tamaño de las respuestas con y sin gzip.
 * Uso: node scripts/measure-payload.js
 * Requiere la API en marcha (npm run dev:api).
 */
import http from 'node:http';

const BASE = process.env.VULNFOLLOWUP_API ?? 'http://localhost:4000';
const url = new URL(BASE);

function rawGet(path, token, encoding) {
  return new Promise((resolve, reject) => {
    const headers = { Accept: 'application/json' };
    if (token) headers.Authorization = `Bearer ${token}`;
    if (encoding) headers['Accept-Encoding'] = encoding;
    const req = http.request(
      { hostname: url.hostname, port: url.port || 80, path: `/api${path}`, method: 'GET', headers },
      (res) => {
        const chunks = [];
        res.on('data', (chunk) => chunks.push(chunk));
        res.on('end', () => resolve({
          status: res.statusCode,
          bytes: Buffer.concat(chunks).length,
          contentEncoding: res.headers['content-encoding'] ?? 'identity',
        }));
      },
    );
    req.on('error', reject);
    req.end();
  });
}

async function main() {
  const login = await fetch(`${BASE}/api/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ role: 'ADMIN' }),
  });
  if (!login.ok) throw new Error(`Login fallido: ${login.status}`);
  const { token } = await login.json();

  console.log(`API: ${BASE}\n`);
  console.log('Ruta'.padEnd(32), 'Sin gzip'.padStart(10), 'Con gzip'.padStart(10), 'Ahorro'.padStart(9));
  console.log('-'.repeat(65));
  for (const path of ['/vulnerabilities', '/dashboard', '/providers', '/audit']) {
    const plain = await rawGet(path, token, 'identity');
    const gzip = await rawGet(path, token, 'gzip');
    const saving = plain.bytes ? (100 * (1 - gzip.bytes / plain.bytes)).toFixed(1) : '0.0';
    console.log(
      path.padEnd(32),
      `${plain.bytes} B`.padStart(10),
      `${gzip.bytes} B`.padStart(10),
      `${saving} %`.padStart(9),
    );
  }
}

main().catch((error) => {
  console.error('No se pudo medir:', error.message);
  process.exit(1);
});
