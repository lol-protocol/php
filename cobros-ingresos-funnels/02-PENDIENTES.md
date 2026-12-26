# 📝 Pendientes · cobros-ingresos-funnels

Ordenados por prioridad. Los LOC son estimaciones gruesas, no medidas sobre el código.

## 🔴 Alta
1. 🐧 **Probar en Ubuntu 26.04.** PHP 8.5 ya se probó (la suite completa y PHPStan, y la CI lo corre); falta el sistema
	operativo completo, con el PHP y el PostgreSQL que traiga. ~0 LOC si pasa; si no, lo que salga.
2. 🌐 **Servidor real.** El despliegue (`docs/DESPLIEGUE.md` y `deploy/desplegar-vps.sh`) se probó contra carpetas
	locales, no contra un VPS; tampoco la ruta con `vps-setup/` ni el `tar` de Windows del LÉEME. Hacer el primer
	despliegue (con un respaldo antes de migrar: la `021` borra las fechas de nacimiento) y anotar lo que falle.

## 🟠 Media
3. 🌍 **Mayoría de edad de 7 países** (BO, CM, ID, NI, NZ, TN y EE. UU.): hoy todos en 18. La investigación y el `UPDATE`
	propuesto están en `docs/MAYORIA-DE-EDAD-A-REVISAR.md`; decide una persona, no se aplicó nada.
4. 💾 **Respaldos al disco externo:** quién copia, cada cuánto y cuánto se conserva quedaron «a definir»
	(`docs/RESPALDOS-A-DISCO-EXTERNO.md`).
5. 🧱 **Archivos de más de 100 líneas que faltan por partir.** Ninguno pasa de 100 líneas de código (sin comentarios ni blancos);
	unos 27 pasan de 100 totales. Los que tenían margen ya se aligeraron moviendo su documentación a `docs/` o partiéndolos; los que
	quedan tienen poco o ningún comentario que mover (`Config` no baja de 100 aunque se le saque todo el texto), así que hay que
	partirlos. Cuáles son cambia con cada PR, así que no se nombran: los lista `find src -name '*.php' | xargs wc -l | sort -rn`.
	Un PR por archivo, sin cambiar lo que hacen.
6. 📜 **Texto original del banco central de Zimbabue** para la equivalencia ZWL → ZWG (2.498,7242): hoy está
	confirmada por avisos de la Bolsa de Valores de Zimbabue, no por el texto del banco. ~5 LOC de README.

## ✅ Ya resuelto (para no repetirlo)
- Exportar a CSV las notas de crédito (`?page=notas-csv`, `CsvDeNotasDeCredito`): baja todas las del estado elegido.
- `bin/purgar_anonimizados.php` ya dice cuántos clientes purgó (lo que devuelve `purgarVencidos()`), y
	`pendientesDePurga()` tiene su llamador en la app (`EstadoDelSistema`, la fila «Anonimizados» de `bin/estado.php`): no hay
	nada que cambiar ni que marcar `@deprecated`.
- PHP 8.5: `$http_response_header` está deprecada; `ComprobadorDeAcceso` y `DescargaDeTasas` usan `fopen` y
	`stream_get_meta_data()`, y la CI corre 8.3, 8.4 y 8.5.
- Montos de tres decimales (migración 019) y catálogo cotejado con ISO.
- `composer audit` en la CI: **decidido que no** (ver README, «Dependencias»).
