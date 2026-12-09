# Informe de sostenibilidad · VulnFollowUp

## 1. Relación con los ODS

| ODS | Relación |
| --- | --- |
| **ODS 8 · Trabajo decente y crecimiento económico** | Digitaliza la gestión de seguridad de pymes TIC y mejora su capacidad de trabajar con clientes financieros. |
| **ODS 9 · Industria, innovación e infraestructura** | Aporta una infraestructura ligera y segura para gestionar riesgos tecnológicos. |
| **ODS 12 · Producción y consumo responsables** | Reduce bytes transferidos, consultas innecesarias y uso de recursos mediante compresión e índices. |
| **ODS 16 · Paz, justicia e instituciones sólidas** | Mejora la trazabilidad, la transparencia y la rendición de cuentas ante clientes y supervisores. |

## 2. Impactos

### Ambientales

- Consumo eléctrico de servidores y red.
- Tráfico de datos entre cliente y API.
- Almacenamiento de informes y copias de seguridad.
- Ciclo de vida de dispositivos de los usuarios.

### Sociales

- Mejora de la postura de seguridad de la organización.
- Trabajo más ordenado y menos dependiente de correos.
- Formación implícita en buenas prácticas de gestión de vulnerabilidades.

### Económicos

- Menos horas dedicadas a preparar informes manuales.
- Menor riesgo de sanciones o pérdida de clientes por incidentes.
- Coste de infraestructura bajo (SQLite y stack open source).

## 3. Buenas prácticas aplicadas y medición

| Práctica | Antes | Después | Ahorro |
| --- | ---: | ---: | ---: |
| Compresión gzip en `/api/vulnerabilities` | 15 530 B | 2 956 B | **81,0 %** |
| Compresión gzip en `/api/dashboard` | 1 961 B | 730 B | **62,8 %** |
| Compresión gzip en `/api/audit` | 2 065 B | 639 B | **69,1 %** |
| Índices SQLite por estado y severidad | Escaneo completo | Búsqueda indexada | Menos I/O |
| WAL | Bloqueos de lectura/escritura | Lecturas concurrentes | Menos esperas |
| Paginación en cliente | 10 registros por página | Menos nodos en pantalla | Menos render |
| Datos de demo pequeños | 24 vulnerabilidades | Carga rápida | Menos red |

**Método:** `npm run measure:payload` mide bytes reales con y sin `Accept-Encoding: gzip` contra la API en marcha. Los datos corresponden a la semilla de 24 vulnerabilidades.

## 4. Estimación de huella

No se dispone de medición eléctrica directa. Se usa una estimación relativa:

- Una respuesta de 15,5 KB frente a 3 KB reduce el tráfico un 81 %.
- Si un analista consulta el listado 40 veces al día, el ahorro es de aproximadamente 500 KB diarios por usuario.
- Con 10 usuarios y 220 días laborables, el ahorro anual supera los **1 GB** de transferencia.

Son cifras modestas a escala global, pero demuestran una práctica replicable: medir, optimizar y volver a medir.

## 5. Resiliencia como sostenibilidad del negocio

La sostenibilidad no es solo ambiental. Una empresa que pierde datos o no puede demostrar sus controles pone en riesgo su continuidad. VulnFollowUp contribuye a:

- Conservar evidencias de remediación.
- Detectar proveedores con revisiones vencidas.
- Reducir el tiempo de respuesta ante una incidencia.
- Facilitar informes periódicos al comité de riesgos.

## 6. Mejoras futuras

1. Cachear respuestas de solo lectura con ETag.
2. Compresión Brotli cuando el cliente la soporte.
3. Modo oscuro para reducir consumo en pantallas OLED.
4. Limpieza automática de informes antiguos.
5. Medición de consumo con herramientas como Lighthouse y GreenFrame.

## 7. Conclusión

Las mejoras aplicadas son sencillas y medibles. La compresión gzip reduce el payload del listado un 81 % y los índices/WAL reducen el trabajo de la base de datos. El siguiente paso es convertir la medición en una rutina de cada entrega.
