# 🤖 Contexto para otra IA: `document-formats/`

Medidas de papel, documentos, libros y pantallas en CSV, con librería de JavaScript, demo y esquema SQL. Lee antes el `CLAUDE.md` de la raíz. El resto de la documentación del módulo está en inglés: síguela en inglés; estos tres archivos `00-` y `02-` son para la persona y van en español.

## Stack
- JavaScript sin dependencias ni empaquetador (Node 22 solo para pruebas y herramientas).
- PHP 8.3 para importar los CSV a MySQL 8.0 o MariaDB 10.11 (son las versiones que prueba la CI).
- Python 3.13 con Playwright 1.55.0 para la prueba de navegador.

## Arquitectura
- `countries/`, `formats/`, `devices/`, `specs/`: los datos, a mano.
- `src/`: la librería, un módulo por clase. `tools/build_library.js` los junta en `app/document-formats.js`, que **no se edita**.
- `app/`: la demo. `app/demo/` tiene un archivo por pestaña; `app/translations/`, los 30 idiomas.
- `tools/import_database.php`: de CSV a SQL. `tools/generate_api_examples.js`: refresca los ejemplos de `api_reference.json`.
- `manifiesto.tsv`: una fila por archivo.

## Decisiones (no las cambies sin preguntar)
- Los nombres de archivo mezclan mayúsculas a propósito (`Tutorials.md`, `Localization.md`).
- Los módulos de `src/` comparten un solo ámbito: el orden de `MODULES` en `tools/build_library.js` importa.
- `index.html` no lleva scripts ni estilos en línea, para poder servirse con una CSP estricta.
- Las tablas de proveedores, precios y variantes están reservadas y vacías a propósito.

## Comandos
- Desde la raíz: `node --test 'document-formats/tests/*.test.js'`
- Desde esta carpeta: `node tools/build_library.js` y `node tools/generate_api_examples.js`
- Desde la raíz, con Chromium: `python3 document-formats/tests/pruebas_navegador.py`
- Desde la raíz, tras añadir o cambiar archivos: `python3 .github/scripts/manifiesto.py document-formats`
- Desplegar: `bash document-formats/despliegue/desplegar-vps.sh <destino>` simula; con `--aplicar` copia `app/` y los datos
- Importar: `php document-formats/tools/import_database.php` con `DB_DSN`, `DB_USER` y `DB_PASSWORD`
