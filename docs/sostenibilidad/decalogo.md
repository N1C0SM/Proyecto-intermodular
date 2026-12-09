# Decálogo de buenas prácticas de software sostenible

1. **Mide antes de optimizar.** Registra tamaño de respuestas, tiempos y número de peticiones.
2. **Comprime lo que se transfiere.** gzip para texto y Brotli cuando esté disponible.
3. **No envíes más datos de los necesarios.** Filtra, pagina y selecciona solo los campos útiles.
4. **Indexa las consultas frecuentes.** Evita escaneos completos en tablas grandes.
5. **Usa transacciones cortas.** Mantén las escrituras atómicas y libera la base cuanto antes.
6. **Cachea lo que no cambia.** Assets estáticos con hash, ETag y cabeceras de caché.
7. **Evita trabajo repetido.** Reutiliza componentes, consultas y resultados.
8. **Limpia lo que ya no sirve.** Informes temporales, logs y datos de demo deben caducar.
9. **Diseña para el dispositivo.** Modo oscuro, imágenes optimizadas y menos animaciones.
10. **Mide el impacto y compártelo.** Incluye una tabla antes/después en cada entrega.
