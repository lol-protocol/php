# 🤖 Contexto para otra IA: `iconos-tools/`

Generador y validador de los tres sets de iconos SVG 2.5D y de `galeria-iconos.html`. Lee antes el `CLAUDE.md` de la raíz. El detalle está en `README.md`.

## Stack
Python 3.10 o más (la CI usa 3.13). `build.py` y `validate.py` no necesitan nada más; `similares.py`, las dependencias de `requirements.txt`.

## Arquitectura
- `genealogia/`, `biblioteca/`, `pos.py`: cada icono, definido una sola vez.
- `comunes.py`: los iconos que comparten varios sets.
- `lib.py` (fachada de `piezas/`) y `kit.py`: las primitivas de dibujo.
- `catalogo.py`: variantes, prefijos permitidos y etiquetas de la galería.
- Salida: `iconos-<set>/{color,lineas,gris}/`, un `sprite.svg` por variante y `galeria-iconos.html`. **No se edita a mano.**

## Decisiones (no las cambies sin preguntar)
- `build.py` (escribe) y `validate.py` (comprueba) están separados a propósito, sin el `--comprobar` de otros proyectos.
- Tres variantes con los mismos archivos y formas. Lienzo de 64x64, sin texto dentro del SVG.
- Los nombres son `<prefijo>_<descripcion>` y el prefijo tiene que estar en `catalogo.PREFIXES`.
- Dos iconos casi iguales a 24 px son un fallo. Las excepciones van en `ACEPTADOS`, con su motivo.

## Comandos (desde la raíz)
- `python3 iconos-tools/build.py` (después, `git status` no debe mostrar cambios inesperados)
- `python3 iconos-tools/validate.py`
- `python3 iconos-tools/similares.py`

Los números de iconos de cada README los comprueba `validate.py`: si añades uno, actualízalos.
