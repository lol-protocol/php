# 📝 Cambios del pulido · defamatory-content-review

La historia completa de la librería está en [`CHANGELOG.md`](CHANGELOG.md).

## Segunda pasada del 25-dic-2026
- ✅ **C1** · `bin/review-sheets.php` y `bin/false-positives.php` · `fputcsv()` recibe el escape vacío, que PHP 8.4 y 8.5 piden: sin él, el aviso podía mezclarse con el CSV. Los datos son los mismos; solo cambian las comillas de las celdas con `\`.

## Pasada del 25-dic-2026
- ✅ **C1** · `README.md` · el nginx de ejemplo acepta 64 KB, como el endpoint. Con 16 KB rechazaba textos válidos (probado: 413).
- ✅ **C2** · `README.md` · cómo pasar las variables `MODERAR_*` a PHP-FPM, que ignora las del sistema (probado con nginx y FPM 8.3).
- ✅ **C3** · `src/Http/RateLimiter.php` y su prueba · borra, una vez por hora, los archivos de clientes que no vuelven.
- ✅ **C4, D1** · `00-LEEME.md` · el despliegue va con `sudo` (el respaldo se guarda en `/var/backups/`) o con `--respaldos=RUTA`.
- ✅ **C5** · `src/Http/ModerationEndpoint.php` · el comentario decía que se acepta «es»; responde 400. Solo cambia el comentario.
- ✅ **D2** · `00-CONTEXTO_IA.md` · agrega `TermNormalizer`, `PlainNative` y la trampa de PHP-FPM.
- ✅ **D4** · `02-PENDIENTES.md` · agrega la carga inicial en español.
- ➖ **D3** · `despliegue/desplegar-vps.sh` · sin cambios: ya simula, respalda y no borra.

C6 es de `Parsing-fb-in-mas/` y C7 de `phone-directory/`: van en su propio PR.

## Pasada del 24-dic-2026: hallazgos corregidos
- ✅ **C1** · `../.github/workflows/pruebas-defamatory-content-review.yml` y `README.md` · las pruebas corren también en PHP 8.5,
	el que trae Ubuntu 26.04.
- ✅ **C2** · `manifiesto.tsv` · regenerado: le faltaban tres archivos y tenía viejas las líneas de otros.
- ✅ **C3** · `02-PENDIENTES.md` · el punto de PHPStan en `phone-directory/` pasa a resuelto: las dos carpetas están en nivel 9.
- ✅ **C4** · `00-LEEME.md` · aclara la ruta del endpoint: `/moderar` en la demo y `/moderar.php` publicado.
- ✅ **C6** · `src/Chat/SpacedLetters.php` y `src/Normalization/StyledLetters.php` · PHPStan daba tres avisos solo en PHP 8.5 (una
	clave que podía ser `null` y dos `chr()` sin límite a la vista). Tres líneas; el resultado es el mismo.

## Archivos nuevos
- ✅ **D2** · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, dependencias y comandos, para otra IA.
- ✅ **D3** · `despliegue/desplegar-vps.sh` · copia la librería al VPS. Sin `--aplicar` solo simula; con él respalda y copia, sin
	borrar nada. No configura nginx ni el dominio.

El hallazgo C5 y la otra mitad de C1 son de `newsletter-plugin/` y van en su propio PR.

## Lo que NO se pudo comprobar
- El despliegue en un VPS real: el script se probó con `rsync` contra carpetas temporales.
- Ubuntu 26.04 completo: la CI corre PHP 8.5 sobre Ubuntu 24.04.
