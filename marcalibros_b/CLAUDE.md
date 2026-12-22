# Marcalibros

Lee `docs/PLAN.md` antes de empezar: contiene las decisiones tomadas, el estado del prototipo y las mejoras pendientes.

- Idioma de trabajo: español.
- Generar: `python generator/bin/construir.py --movimiento romanticismo` (o `--all`; `python generator/bin/construir_paralelo.py` hace lo mismo con un proceso por movimiento, más rápido en máquinas con varios núcleos, y es lo que usa la CI).
- La fuente de verdad es `datos/estaticos/catalogo/taxonomia.yaml`. No edites a mano `salida/`, `datos/generados/` ni `marca/`: son salida del generador.
- Formato: solo vertical, 200×1400 (1:7). No generes versiones horizontales.
- El catálogo completo (`salida/`) no se versiona: está en `.gitignore` y lo publica la CI como artefacto. En git van los datos (`datos/estaticos/`), lo generado que se versiona (`datos/generados/`: manifest, muestras y hashes de referencia), el generador y los tests.
- Dónde va cada cosa: lo que escribe una persona, en `datos/estaticos/`; lo que produce un script y se versiona, en `datos/generados/`; el catálogo completo, en `salida/`; el código, en `generator/`, `editor/` y `tests/`. Las rutas se piden siempre a `generator/nucleo/rutas.py` (`CATALOGO`, `GENERADOS`, `SALIDA`, `FUENTES`, `ESQUEMAS`…), nunca se escriben a mano.
- Tras cambiar plantillas a propósito: `python tests/catalogo/test_generador.py --actualizar` (reescribe `datos/generados/hashes_referencia.json`) y revisa las hojas de `salida/revision/`.
- Pruebas rápidas (segundos, sin generar el catálogo): `python -m pytest -q -m "not lento"`. Las marcadas `lento` generan las 2000 piezas o usan Chromium; la CI corre todo.
- `editor/index.html` carga los datos del generador (paletas, franja, límites, catálogo) de `datos/generados/editor-datos.js`, que se genera y se versiona: tras tocar esos datos, `python generator/bin/editor_datos.py` (y `--comprobar` para verificarlo, como hace una prueba). La página son tres archivos (`index.html`, `editor.css`, `editor.js`) más ese `.js` de datos: para publicarla donde solo cabe un HTML, `python generator/bin/editor_datos.py --empaquetar` escribe `salida/editor/index.html` con todo dentro.
- Solo los módulos de `MODULOS_DE_RENDER` (generator/construccion/claves.py) invalidan la caché del catálogo: editor, modelo, marca, revisión y Gutenberg pueden cambiar sin rehacer las 2000 piezas.
- Orden: los scripts van en `generator/bin/` (cada uno empieza con `import _arranque`), lo que dibuja las piezas en `generator/nucleo/` y el resto en paquetes por tema; las pruebas, en `tests/<tema>/` con su apoyo en `tests/apoyo/`. Un archivo nuevo va en la carpeta de su tema, nunca suelto en `generator/`.
- Nombres: un nombre con guion bajo (`_suelo`) es privado de su archivo; si otro módulo (o una prueba) lo importa, se llama sin guion bajo y con un nombre que diga lo que hace (`suelo_bajo`, `bloqueo_de_cache`). `tests/catalogo/test_nombres_privados.py` lo comprueba.
- Archivos de unas 30 a 100 líneas, en `generator/` y en `tests/`: al añadir código, cabe en el archivo de su tema o se crea uno nuevo (mapa en «Modularización» de `docs/PLAN.md`). Las pruebas parchean `construccion.ajustes`, `editor.subidas` y `datos_editor.miniaturas`, no copias de sus constantes; para el build en un directorio temporal, `raiz_temporal()` de `tests/apoyo/apoyo_comun.py`.
- `manifiesto.tsv` es una fila por archivo versionado y se genera: tras añadir, borrar o cambiar un archivo, `python generator/bin/manifiesto_tsv.py` (con `git add` antes, porque lee `git ls-files`) y commitea lo que cambie; `test_manifiesto.py` falla si no está al día.
