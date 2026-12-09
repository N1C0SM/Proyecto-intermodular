# Pruebas y verificación

Todas las pruebas se ejecutan contra la API real y usan datos sintéticos. La API debe estar en marcha:

```bash
npm run dev:api
# o: npm start
```

## 1. Pruebas de API

```bash
npm run test:api
```

**Resultado actual: 67 comprobaciones correctas, 0 fallidas.**

Cubre:

| Bloque | Comprobaciones |
| --- | --- |
| Salud y autenticación | `/health`, login, `/auth/me`, 401 sin token, 403 por rol |
| Dashboard | Totales, severidades, alias `/dashboard/summary` |
| Activos | CRUD, filtro por búsqueda, borrado |
| Vulnerabilidades y CVSS | 4 casos inválidos, alta, severidad derivada, activos N:M, estado, comentarios, valoración CVSS, filtros combinados |
| Proveedores TIC | Alta, vínculos, métricas, informe agregado e individual, regla `atRisk` |
| Importación | 20 registros correctos, fichero erróneo, rollback sin cambios |
| Informes | CSV, proceso externo, descarga del informe generado |
| Usuarios y configuración | CRUD, no exposición de contraseñas, validación de settings |

## 2. Prueba de concurrencia

```bash
npm run test:concurrency
```

**Resultado actual: 8 comprobaciones correctas, 0 fallidas.**

Lanza dos `PATCH /vulnerabilities/:id/status` simultáneos con la misma versión:

- Exactamente una actualización prospera.
- La otra recibe **409** y el estado actual.
- La evidencia de la ganadora se conserva (no hay pérdida).
- `version` avanza una sola vez.
- La parte perdedora reintenta con la versión actual y ambas quedan registradas.

Recurso compartido: el estado y la versión de una vulnerabilidad. Sin control optimista, la segunda escritura sobrescribiría la primera.

## 3. Pruebas de seguridad

```bash
npm run test:security
```

**Resultado actual: 6 comprobaciones correctas, 0 fallidas.**

- Todas las contraseñas de la base usan `scrypt$<salt>$<hash>`.
- Ninguna contraseña de demo está en texto plano.
- Login correcto e incorrecto.
- La API no devuelve el campo `password`.

## 4. Medición de payload (sostenibilidad)

```bash
npm run measure:payload
```

Medición real con la semilla actual (24 vulnerabilidades):

| Ruta | Sin gzip | Con gzip | Ahorro |
| --- | ---: | ---: | ---: |
| `/api/vulnerabilities` | 15 530 B | 2 956 B | **81,0 %** |
| `/api/dashboard` | 1 961 B | 730 B | **62,8 %** |
| `/api/providers` | 2 391 B | 756 B | **68,4 %** |
| `/api/audit` | 2 065 B | 639 B | **69,1 %** |

La compresión se aplica en el middleware gzip del servidor para respuestas de texto mayores de 1 KB.

## 5. Otras verificaciones

```bash
npm run build
```

Compila la SPA con Vite (2019 módulos) sin errores. El aviso de chunk > 500 kB es informativo; se puede resolver con `import()` dinámico en una ampliación.

## 6. Reproducibilidad

- `npm install` instala dependencias bloqueadas por `package-lock.json`.
- `npm run test:api` restablece la base al final (`POST /demo/reset`).
- Las pruebas no requieren MAMP, Apache, MySQL ni Java.
- Node.js 22.5+ (probado con Node 26).
