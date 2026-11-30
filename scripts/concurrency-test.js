const BASE = process.env.VULNFOLLOWUP_API ?? 'http://localhost:4000';

async function call(endpoint, { method = 'GET', body, token } = {}) {
  const response = await fetch(`${BASE}/api${endpoint}`, {
    method,
    headers: {
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: body ? JSON.stringify(body) : undefined,
  });
  return { status: response.status, data: await response.json() };
}

function check(name, condition, detail = '') {
  if (condition) console.log(`  OK  ${name}`);
  else {
    console.error(`  KO  ${name}${detail ? ` → ${detail}` : ''}`);
    process.exitCode = 1;
  }
}

async function main() {
  const login = await call('/auth/login', { method: 'POST', body: { role: 'ADMIN' } });
  const token = login.data.token;
  await call('/demo/reset', { method: 'POST', token });

  const target = (await call('/vulnerabilities/1', { token })).data;
  console.log(`→ Objetivo: ${target.identifier}, versión ${target.version}, estado ${target.status}`);

  console.log('\nLanzando dos actualizaciones simultáneas con la misma versión…');
  const [a, b] = await Promise.all([
    call('/vulnerabilities/1/status', { method: 'PATCH', token, body: { status: 'RESUELTA', evidence: 'Actualización A', version: target.version } }),
    call('/vulnerabilities/1/status', { method: 'PATCH', token, body: { status: 'CERRADA', evidence: 'Actualización B', version: target.version } }),
  ]);

  check('una actualización se aplica', [200, 409].includes(a.status) && [200, 409].includes(b.status), `${a.status}, ${b.status}`);
  check('exactamente una prospera', [a.status, b.status].filter((s) => s === 200).length === 1, `${a.status}, ${b.status}`);
  check('la otra detecta el conflicto', [a.status, b.status].filter((s) => s === 409).length === 1, `${a.status}, ${b.status}`);

  const winner = a.status === 200 ? a.data : b.data;
  const finalState = (await call('/vulnerabilities/1', { token })).data;
  check('el estado final corresponde a la actualización ganadora', finalState.status === winner.status, `${finalState.status} vs ${winner.status}`);
  check('la evidencia ganadora se conserva (sin pérdida)', finalState.evidence === winner.evidence, `${finalState.evidence} vs ${winner.evidence}`);
  check('la versión avanza una sola vez', finalState.version === target.version + 1, `${finalState.version} vs ${target.version + 1}`);

  console.log('\nSegunda ronda: la parte perdedora reintenta con la versión actual…');
  const retry = await call('/vulnerabilities/1/status', { method: 'PATCH', token, body: { status: 'CERRADA', evidence: 'Reintento tras conflicto', version: finalState.version } });
  check('el reintento se aplica', retry.status === 200, String(retry.status));
  const final = (await call('/vulnerabilities/1', { token })).data;
  check('ambas actualizaciones quedan registradas secuencialmente', final.version === target.version + 2 && final.status === 'CERRADA', `${final.version} / ${final.status}`);

  await call('/demo/reset', { method: 'POST', token });
  console.log('\nPrueba de concurrencia finalizada.');
}

main().catch((error) => {
  console.error('Error inesperado:', error);
  process.exit(1);
});
