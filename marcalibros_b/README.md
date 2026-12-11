# Marcalibros — Identidad de marca para Plataforma POS

Marcalibros son los marcadores de lectura con diseño propio (libros en SVG y paisajes en JPG) para Plataforma POS, la herramienta de etiquetado NLP sobre textos de Project Gutenberg, y para su lector de textos.

**Formato: solo vertical, 200×1400 px (proporción 1:7).** Cada pieza reserva una franja central de 168×420 px para el texto, libre de sol y de motivos, con contraste mínimo de 4,5:1 (si hace falta, lleva un velo translúcido horneado en la propia franja).

## Contenido

- `catalog/taxonomia.yaml`: movimientos, autores y obras. Es la fuente de verdad. Ver también `catalog/motivos.yaml` (biblioteca de motivos) y `catalog/animos.yaml` (ánimo → paletas).
- `catalog/manifest.json`: índice generado de todos los marcalibros (versionado), con zona y lengua de cada autor (`catalog/regiones.yaml`).
- `catalog/muestras/`: unas pocas piezas de ejemplo por movimiento (versionadas).
- Hoy: 15 movimientos, 2000 marcalibros (200 JPG y 1800 SVG): 10 movimientos con 15 autores y 5 (Renacimiento, Ilustración, Expresionismo, Surrealismo y Literaturas de Oriente) con 10, todos con 10 obras.
- `catalog/svg/`, `catalog/jpg/`, `catalog/jpg2x/` (los JPG a 400×2800; los SVG son vectoriales y escalan solos), `catalog/revision/`: **catálogo completo, salida del generador. No está en git**: lo publica el flujo de CI como artefacto `marcalibros-catalogo` (`.github/workflows/marcalibros-b.yml`, en la raíz del repo).
- `generator/`: generador reproducible. Misma entrada, misma salida. **Incremental**: solo rehace las piezas cuya configuración, o cuyo código, haya cambiado (caché en `catalog/.cache`, fuera de git).
- `generator/bin/`: los scripts (`construir.py`, `construir_paralelo.py`, `marca.py`, `editor_datos.py`…); `generator/nucleo/`: escena, color, renderers, muestreo, regiones y rutas; el resto de `generator/` son paquetes por tema.
- `tests/`: pruebas por tema (`catalogo/`, `editor_web/`, `libros_gutenberg/`, `identidad_marca/`), sus módulos de apoyo en `tests/apoyo/` y los hashes de referencia en `tests/catalogo/`.
- `manifiesto.tsv`: el inventario por archivo (qué es, líneas y LOC, lenguaje y versión de Python, calidad y banderas: comentarios, datos en duro, emoji, generado). Lo genera `python generator/bin/manifiesto_tsv.py` y una prueba comprueba que esté al día.

## Generar en local

    pip install -r generator/requirements.txt -r generator/requirements-dev.txt
    python generator/bin/construir.py --movimiento romanticismo     # o --all
    python generator/bin/construir_paralelo.py                      # todo, un proceso por movimiento (lo que usa la CI)
    python -m pytest -q tests
    python generator/bin/construir.py --all --forzar              # ignora la caché y lo rehace todo

Requiere Chromium (variable `CHROMIUM` o `/opt/pw-browsers/chromium`): el QA rasteriza cada SVG con un navegador real. Python 3.13.

## Convenciones

- Cada marcalibro sale en un solo formato: la variante 01 de cada autor es JPG (paisaje con grano, calidad 85, sin metadatos); el resto, SVG.
- Los colores se definen una sola vez, en `generator/plantillas/paletas/` (el paquete `plantillas/` reparte el dibujo en archivos pequeños: `paletas/`, `motivos/` y `adornos/`, uno por tema o movimiento), y se reutilizan en SVG y en raster.
- Archivos pequeños: de unas 30 a 100 líneas (los paquetes `plantillas/`, `construccion/`, `qa/`, `texto/`…; el mapa está en «Modularización» de `PLAN.md`).
- Estado, decisiones y pendientes: `PLAN.md`.
