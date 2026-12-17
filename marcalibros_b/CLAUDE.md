# Marcalibros

Lee `PLAN.md` antes de empezar: contiene las decisiones tomadas, el estado del prototipo y las mejoras pendientes.

- Idioma de trabajo: español.
- Generar: `python generator/bin/construir.py --movimiento romanticismo` (o `--all`; `python generator/bin/construir_paralelo.py` hace lo mismo con un proceso por movimiento, más rápido en máquinas con varios núcleos, y es lo que usa la CI).
- La fuente de verdad es `catalog/taxonomia.yaml`. No edites a mano `catalog/svg/`, `catalog/jpg/` ni `catalog/manifest.json`: son salida del generador.
- Formato: solo vertical, 200×1400 (1:7). No generes versiones horizontales.
- El catálogo completo (`catalog/svg|jpg|jpg2x|revision`) no se versiona: está en `.gitignore` y lo publica la CI como artefacto. En git solo van taxonomía, generador, tests, manifest y `catalog/muestras/`.
- Tras cambiar plantillas a propósito: `python tests/catalogo/test_generador.py --actualizar` y revisa las hojas de `catalog/revision/`.
- Pruebas rápidas (segundos, sin generar el catálogo): `python -m pytest -q -m "not lento"`. Las marcadas `lento` generan las 2000 piezas o usan Chromium; la CI corre todo.
- `editor/index.html` copia datos del generador (paletas, franja, límites): tras tocarlos, `python generator/bin/editor_datos.py` (y `--comprobar` para verificarlo, como hace una prueba).
- Solo los módulos de `MODULOS_DE_RENDER` (generator/construccion/claves.py) invalidan la caché del catálogo: editor, modelo, marca, revisión y Gutenberg pueden cambiar sin rehacer las 2000 piezas.
- Orden: los scripts van en `generator/bin/` (cada uno empieza con `import _arranque`), lo que dibuja las piezas en `generator/nucleo/` y el resto en paquetes por tema; las pruebas, en `tests/<tema>/` con su apoyo en `tests/apoyo/`. Un archivo nuevo va en la carpeta de su tema, nunca suelto en `generator/`.
- Archivos de unas 30 a 100 líneas, en `generator/` y en `tests/`: al añadir código, cabe en el archivo de su tema o se crea uno nuevo (mapa en «Modularización» de `PLAN.md`). Las pruebas parchean `construccion.ajustes`, `editor.subidas` y `datos_editor.miniaturas`, no copias de sus constantes.
- `manifiesto.tsv` es una fila por archivo versionado y se genera: tras añadir, borrar o cambiar un archivo, `python generator/bin/manifiesto_tsv.py` (con `git add` antes, porque lee `git ls-files`) y commitea lo que cambie; `test_manifiesto.py` falla si no está al día.
