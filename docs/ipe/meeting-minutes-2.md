# Acta de seguimiento 2

**Fecha:** 30 de octubre de 2026
**Hora:** 16:00-16:35
**Lugar:** Aula de informática
**Asistentes:** Miembro A, Miembro B, Miembro C

## Orden del día

1. Revisión del avance técnico.
2. Estado de las pruebas.
3. Documentación y defensa.
4. Bloqueantes.

## Avance

- API REST completa con autenticación, activos, vulnerabilidades, proveedores, usuarios y auditoría.
- SPA React conectada a la API, con dashboard, filtros, detalle y formularios.
- Importación JSON transaccional y validación CVSS.
- Control optimista de concurrencia con respuesta 409.
- Endpoints de valoración CVSS e informe individual de proveedor.
- Generación de informes mediante proceso hijo.
- Contraseñas migradas a scrypt con salt.

## Pruebas

| Prueba | Resultado |
| --- | --- |
| `npm run test:api` | 67 correctas, 0 fallidas |
| `npm run test:concurrency` | 8 correctas, 0 fallidas |
| `npm run test:security` | 6 correctas, 0 fallidas |
| `npm run build` | Compilación correcta |

## Decisiones

- No añadir Docker ni Electron en esta entrega para no desviar el foco del núcleo.
- Documentar la app Android como trabajo futuro con el contrato de API ya definido.
- Medir la compresión gzip para el informe de sostenibilidad.

## Bloqueantes

- Falta cerrar la memoria y el vídeo.
- Hay que revisar el contraste y el foco de teclado en los modales.
- Pendiente decidir si se añade rate limiting antes de la defensa.

## Acciones

| Acción | Responsable | Fecha |
| --- | --- | --- |
| Completar documentación transversal | C | 06/11/2026 |
| Grabar vídeo en inglés | Todos | 10/11/2026 |
| Revisar modelo de amenazas | A | 07/11/2026 |
| Preparar preguntas de defensa | B | 11/11/2026 |

**Próxima reunión:** 13 de noviembre de 2026.
