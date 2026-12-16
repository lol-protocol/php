# 📝 Pendientes · cobros-ingresos-funnels

Ordenados por prioridad. Los LOC son estimaciones gruesas, no medidas sobre el código.

## 🔴 Alta
1. 🐧 **Probar en Ubuntu 26.04.** PHP 8.5 ya se probó (973 pruebas y PHPStan, y la CI lo corre); falta el sistema
	operativo completo, con el PHP y el PostgreSQL que traiga. ~0 LOC si pasa; si no, lo que salga.
2. 🌐 **Servidor real.** El despliegue (`docs/DESPLIEGUE.md` y `deploy/desplegar-vps.sh`) se probó contra carpetas
	locales, no contra un VPS. Hacer el primer despliegue y anotar lo que falle.

## 🟠 Media
3. 📜 **Texto original del banco central de Zimbabue** para la equivalencia ZWL → ZWG (2.498,7242): hoy está
	confirmada por avisos de la Bolsa de Valores de Zimbabue, no por el texto del banco. ~5 LOC de README.
4. 🔌 **`AnonimizacionRepository::pendientesDePurga()`** no tiene llamadores en la app, solo una prueba. Decidir si
	`bin/purgar_anonimizados.php` debe usarlo o marcarlo `@deprecated`. ~5 LOC.

## 🟢 Baja
5. 📤 **Exportar a CSV las notas de crédito.** Ya exportan cobros, cobranza, flujo de caja, pagos, funnel, cohortes y
	tasas (`?page=...-csv`); las notas no. ~60–80 LOC con prueba y README.

## ✅ Ya resuelto (para no repetirlo)
- PHP 8.5: `$http_response_header` está deprecada; `ComprobadorDeAcceso` y `DescargaDeTasas` usan `fopen` y
	`stream_get_meta_data()`, y la CI corre 8.3, 8.4 y 8.5.
- Montos de tres decimales (migración 019) y catálogo cotejado con ISO.
- `composer audit` en la CI: **decidido que no** (ver README, «Dependencias»).
