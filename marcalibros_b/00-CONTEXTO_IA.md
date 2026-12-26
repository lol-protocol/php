# 🤖 Contexto para otra IA: `marcalibros_b/`

**Lee primero [`CLAUDE.md`](CLAUDE.md)**, de esta carpeta, y luego [`docs/PLAN.md`](docs/PLAN.md): ahí están las reglas y las decisiones. Aquí solo está el mapa. No confundir con `marcalibros-plataforma-pos-brand-identity/`, que es otro proyecto (horizontal, 7:1).

## Stack
Python 3.13 (Pillow, PyYAML, numpy, fonttools y uharfbuzz) y Chromium real para el control de calidad. El editor es HTML y JavaScript, sin empaquetador ni servidor.

## Arquitectura
- `datos/estaticos/`: lo que escribe una persona. `catalogo/taxonomia.yaml` es la fuente de verdad.
- `generator/`: `bin/` (los scripts), `nucleo/` (lo que dibuja) y un paquete por tema.
- `datos/generados/` y `marca/`: lo generado que va en git. **No se edita a mano.**
- `salida/`: el catálogo completo, fuera de git. Lo publica la CI como artefacto.
- `editor/`: la página del editor; lee `datos/generados/editor-datos.js`.
- `tests/<tema>/`: las pruebas.

## Decisiones que más se olvidan
- Solo formato vertical, 200×1400.
- Las rutas se piden a `generator/nucleo/rutas.py`; no se escriben a mano.
- Si añades, borras o cambias un archivo: `git add` y `python generator/bin/manifiesto_tsv.py`.

## Comandos (desde esta carpeta)
- `python -m pytest -q -m "not lento"`: las rápidas.
- `python generator/bin/construir_paralelo.py`: el catálogo completo, como en la CI.
- `python -m pytest -q tests`: todas; necesitan el catálogo ya generado.
