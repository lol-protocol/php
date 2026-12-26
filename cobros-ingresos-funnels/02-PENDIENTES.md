# 📝 Pendientes · cobros-ingresos-funnels

Ordenados por prioridad. Los LOC son estimaciones gruesas, no medidas sobre el código.

## 🔴 Alta
1. 🌐 **Servidor real.** El LÉEME se siguió entero (menos los pasos 1 a 3, que son de Windows) en un Ubuntu 24.04 y un 26.04 limpios,
	pero dentro de un contenedor. Falta lo que ahí no hay: un VPS con su dominio y su certificado, el `tar` de Windows, `systemd` y los
	crons corriendo solos, la descarga real de las tasas y la ruta con `vps-setup/`. Hacer el primer despliegue (con un respaldo antes de
	migrar: la `021` borra las fechas de nacimiento) y anotar lo que falle.

## 🟠 Media
2. 🌍 **Mayoría de edad de 7 países** (BO, CM, ID, NI, NZ, TN y EE. UU.): hoy todos en 18. La investigación y el `UPDATE`
	propuesto están en `docs/MAYORIA-DE-EDAD-A-REVISAR.md`; decide una persona, no se aplicó nada.
3. 💾 **Respaldos al disco externo:** quién copia, cada cuánto y cuánto se conserva quedaron «a definir»
	(`docs/RESPALDOS-A-DISCO-EXTERNO.md`).
4. 🧱 **Archivos de más de 100 líneas que faltan por partir.** Ninguno pasa de 100 líneas de código (sin comentarios ni blancos);
	unos 25 pasan de 100 totales. Los que tenían margen ya se aligeraron moviendo su documentación a `docs/` o partiéndolos; los que
	quedan tienen poco o ningún comentario que mover, así que hay que partirlos. Cuáles son cambia con cada PR, así que no se nombran: los lista `find src -name '*.php' | xargs wc -l | sort -rn`.
	Un PR por archivo, sin cambiar lo que hacen.
5. 📜 **Texto original del banco central de Zimbabue** para la equivalencia ZWL → ZWG (2.498,7242): hoy está
	confirmada por avisos de la Bolsa de Valores de Zimbabue, no por el texto del banco. Es este comunicado del 6 de abril de 2024, que un buscador
	cita con esa cifra: <https://www.rbz.co.zw/documents/press/2024/April/PRESS_STATEMENT_6_APRIL_2024.pdf>. Falta abrirlo (desde la
	sesión en la nube no se llega a ese sitio) y, si coincide, decirlo en el README. ~5 LOC.

## ✅ Ya resuelto (para no repetirlo)
- Exportar a CSV las notas de crédito (`?page=notas-csv`, `CsvDeNotasDeCredito`): baja todas las del estado elegido.
- `bin/purgar_anonimizados.php` ya dice cuántos clientes purgó (lo que devuelve `purgarVencidos()`), y
	`pendientesDePurga()` tiene su llamador en la app (`EstadoDelSistema`, la fila «Anonimizados» de `bin/estado.php`): no hay
	nada que cambiar ni que marcar `@deprecated`.
- Ubuntu 26.04.1 (PHP 8.5.4, PostgreSQL 18.7, nginx 1.28): la suite completa sin omitidas, PHPStan, el despliegue, el alta de un cliente,
	el respaldo y su restauración. Solo cambian los nombres de los paquetes (`php8.5-*`).
- PHP 8.5: `$http_response_header` está deprecada; `ComprobadorDeAcceso` y `DescargaDeTasas` usan `fopen` y
	`stream_get_meta_data()`, y la CI corre 8.3, 8.4 y 8.5.
- Montos de tres decimales (migración 019) y catálogo cotejado con ISO.
- `composer audit` en la CI: **decidido que no** (ver README, «Dependencias»).
