/**
 * Proceso externo de generación de informes.
 * Uso: node server/reports-worker.js <csv|html> <ruta-de-salida>
 *
 * Se lanza desde la API con child_process.spawn (equivalente a ProcessBuilder
 * en Java) y escribe el informe fuera del proceso principal del servidor.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { DatabaseSync } from 'node:sqlite';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const [format = 'csv', output] = process.argv.slice(2);

if (!output) {
  console.error('Uso: node server/reports-worker.js <csv|html> <ruta-de-salida>');
  process.exit(2);
}
if (!['csv', 'html'].includes(format)) {
  console.error(`Formato no soportado: ${format}`);
  process.exit(2);
}

const dbPath = process.env.VULNFOLLOWUP_DB ?? path.join(__dirname, 'data', 'vulnfollowup.db');
if (!fs.existsSync(dbPath)) {
  console.error(`No existe la base de datos: ${dbPath}`);
  process.exit(3);
}

const db = new DatabaseSync(dbPath);
const rows = db.prepare(
  `SELECT v.id, v.identifier, v.title, v.severity, v.score, v.status, v.owner, v.due_date,
          COALESCE(GROUP_CONCAT(a.name, ' | '), '') AS assets
   FROM vulnerabilities v
   LEFT JOIN vulnerability_assets va ON va.vulnerability_id = v.id
   LEFT JOIN assets a ON a.id = va.asset_id
   WHERE v.status IN ('ABIERTA','PENDIENTE_DE_REMEDIACION')
   GROUP BY v.id
   ORDER BY v.score DESC, v.id DESC`,
).all();
db.close();

const generatedAt = new Date().toISOString();
const escapeCsv = (value) => `"${String(value ?? '').replaceAll('"', '""')}"`;
const escapeHtml = (value) => String(value ?? '')
  .replaceAll('&', '&amp;')
  .replaceAll('<', '&lt;')
  .replaceAll('>', '&gt;')
  .replaceAll('"', '&quot;');

let content;
if (format === 'csv') {
  const header = ['ID', 'Identificador', 'Título', 'Severidad', 'Puntuación', 'Estado', 'Responsable', 'Fecha objetivo', 'Activos'];
  const lines = [header.map(escapeCsv).join(',')];
  rows.forEach((v) => lines.push([
    v.id, v.identifier, v.title, v.severity, v.score, v.status, v.owner, v.due_date, v.assets,
  ].map(escapeCsv).join(',')));
  content = `\uFEFF${lines.join('\r\n')}`;
} else {
  const body = rows.map((v) => `
      <tr>
        <td>${escapeHtml(v.identifier)}</td>
        <td>${escapeHtml(v.title)}</td>
        <td><span class="sev sev-${escapeHtml(String(v.severity).toLowerCase())}">${escapeHtml(v.severity)}</span></td>
        <td>${Number(v.score).toFixed(1)}</td>
        <td>${escapeHtml(v.status)}</td>
        <td>${escapeHtml(v.owner || '—')}</td>
        <td>${escapeHtml(v.due_date || '—')}</td>
        <td>${escapeHtml(v.assets)}</td>
      </tr>`).join('');
  content = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>VulnFollowUp · Informe de vulnerabilidades abiertas</title>
  <style>
    body { font-family: Inter, Arial, sans-serif; margin: 32px; color: #1f2430; }
    h1 { margin-bottom: 4px; }
    p.meta { color: #667085; margin-top: 0; }
    table { border-collapse: collapse; width: 100%; font-size: 13px; }
    th, td { border: 1px solid #d8dce6; padding: 8px; text-align: left; vertical-align: top; }
    th { background: #f4f1ff; }
    tr:nth-child(even) td { background: #fafafa; }
    .sev { padding: 2px 8px; border-radius: 10px; font-weight: 600; font-size: 12px; }
    .sev-critica { background: #fee2e2; color: #b91c1c; }
    .sev-alta { background: #ffedd5; color: #c2410c; }
    .sev-media { background: #fef9c3; color: #a16207; }
    .sev-baja { background: #dcfce7; color: #15803d; }
    .sev-ninguna { background: #e5e7eb; color: #374151; }
    footer { margin-top: 24px; font-size: 12px; color: #667085; }
  </style>
</head>
<body>
  <h1>Informe de vulnerabilidades abiertas y pendientes</h1>
  <p class="meta">Generado por proceso externo · ${escapeHtml(generatedAt)} · ${rows.length} registros</p>
  <table>
    <thead><tr><th>Identificador</th><th>Título</th><th>Severidad</th><th>CVSS</th><th>Estado</th><th>Responsable</th><th>Fecha objetivo</th><th>Activos</th></tr></thead>
    <tbody>${body || '<tr><td colspan="8">Sin vulnerabilidades abiertas.</td></tr>'}</tbody>
  </table>
  <footer>VulnFollowUp · Documento de demostración con datos sintéticos.</footer>
</body>
</html>`;
}

fs.mkdirSync(path.dirname(output), { recursive: true });
fs.writeFileSync(output, content, 'utf8');
console.log(JSON.stringify({
  format,
  file: path.basename(output),
  count: rows.length,
  bytes: Buffer.byteLength(content),
  generatedAt,
}));
