#!/usr/bin/env python3
"""Mantiene al día los datos que `editor/index.html` copia del generador (paletas, franja de texto, tonos,
contraste mínimo, velos y límites de subida), para que la vista previa y el servidor no diverjan.

    python generator/bin/editor_datos.py             # reescribe el bloque de datos de la página
    python generator/bin/editor_datos.py --comprobar # sale con error si la página no está al día
    python generator/bin/editor_datos.py --sprites   # escribe editor/plantillas/<movimiento>.jpg y .json

Por cada movimiento: un sprite JPG (miniaturas 80×560 de cada plantilla, para la rejilla) y un JSON con las
escenas en vectores (la vista exacta y nítida del editor). Son el fondo que dibuja `editor.renderizar_receta`
para cada plantilla, sin texto. No se versionan (los genera la CI); sin ellos la página usa una vista aproximada.
"""
import _arranque  # noqa: F401
import argparse
import json
import re
import sys
from nucleo.escena import CELDA_REVISION  # noqa: F401
from datos_editor.contenido import CLAVES, COLUMNAS, PALETAS_EDITOR, RAIZ, _manifiesto, catalogo, datos  # noqa: F401
from datos_editor.miniaturas import SPRITES, escena_compacta, sprites  # noqa: F401

PAGINA = RAIZ / "editor" / "index.html"


INICIO, FIN = "/* DATOS:inicio */", "/* DATOS:fin */"


def bloque():
    return f"{INICIO}{json.dumps(datos(), ensure_ascii=False, indent=2)}{FIN}"


def actualizado(texto):
    """El texto de la página con su bloque de datos al día."""
    nuevo, n = re.subn(re.escape(INICIO) + r".*?" + re.escape(FIN), lambda _: bloque(), texto, count=1, flags=re.S)
    if n != 1:
        raise ValueError("la página no tiene el bloque de datos (DATOS:inicio … DATOS:fin)")
    return nuevo


def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("--comprobar", action="store_true")
    ap.add_argument("--sprites", action="store_true", help="dibuja los sprites de las plantillas en editor/plantillas/")
    ap.add_argument("--movimiento", action="append", help="con --sprites, solo ese movimiento (se puede repetir)")
    args = ap.parse_args(argv)
    if args.sprites:
        hechos = sprites(args.movimiento)
        print(f"sprites: {len(hechos)} movimientos en {SPRITES.relative_to(RAIZ)}/")
        return 0
    actual = PAGINA.read_text(encoding="utf-8")
    nuevo = actualizado(actual)
    if args.comprobar:
        if nuevo != actual:
            print("editor/index.html no está al día con el generador: ejecuta python generator/bin/editor_datos.py")
            return 1
        print("editor/index.html al día")
        return 0
    PAGINA.write_text(nuevo, encoding="utf-8")
    print("editor/index.html actualizado" if nuevo != actual else "editor/index.html ya estaba al día")
    return 0


if __name__ == "__main__":
    sys.exit(main())
