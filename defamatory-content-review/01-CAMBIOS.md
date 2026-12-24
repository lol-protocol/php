# 📝 Cambios del pulido · defamatory-content-review

Pasada del 24-dic-2026. La historia completa de la librería está en [`CHANGELOG.md`](CHANGELOG.md).

## Hallazgos corregidos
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
