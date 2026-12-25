# 🤖 Contexto para otra IA: `Listado-colores/`

Léxico de colores con nombre para el etiquetado *part-of-speech*. Lee antes el `CLAUDE.md` de la raíz. El detalle está en `README.md`.

## Stack
Python 3.10 o más, solo biblioteca estándar. Sin base de datos ni servicio.

## Arquitectura
- `datos/*.csv`: la fuente de verdad, se edita a mano.
- `generar-tabla.py`: el punto de entrada. Valida los datos y escribe `generado/`, `exportes/` y la tabla del README.
- `codigo/`: `nucleo/` (lo común), `validacion/`, `generacion/`, `informes/` y `exportadores/`.
- `exportes/`: para máquinas (`colores.jsonl`, `gazetteer.tsv`, `lexico-ud.tsv`, patrones de spaCy). `manifiesto.json` lleva la versión de los datos.
- `pruebas/`: `unittest`, un módulo por tema.

## Quién lo usa
- `etiquetador-pos/` lee `exportes/lexico-ud.tsv`. Si cambia ese archivo, hay que volver a evaluar el etiquetador y regenerar `citas-pos/datos/dinamicos/segundo-etiquetador.json`: los pasos están en el `CLAUDE.md` de la raíz.

## Decisiones (no las cambies sin preguntar)
- No habrá revisión por hablantes nativos (2026-11-12). Su código está en `_Garbage/`.
- Los significados llevan en qué se apoyan (`evidencia.csv`). Lo que no tiene fuente se dice; no se inventa una.
- La versión sigue `CHANGELOG.md`: mayor si cambia el formato, menor si se suman datos, parche si se corrigen.
- El código sin uso no se borra: se marca `@deprecated` o pasa a `_Garbage/` si la persona lo pide.

## Comandos (desde esta carpeta)
- `python3 generar-tabla.py`: escribe todo lo generado.
- `python3 generar-tabla.py --comprobar`: falla si algo no está al día.
- `python3 -m unittest pruebas`
