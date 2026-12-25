#!/usr/bin/env python3
"""Mantiene al día los datos que `editor/index.html` copia del generador (catálogo de plantillas, paletas, franja
de texto, tonos, contraste mínimo, velos y límites de subida), para que la vista previa y el servidor no diverjan.

    python generator/bin/editor_datos.py              # reescribe datos/generados/editor-datos.js
    python generator/bin/editor_datos.py --comprobar  # sale con error si ese archivo (o lo que la página enlaza) no está al día
    python generator/bin/editor_datos.py --sprites    # escribe editor/plantillas/<movimiento>.jpg y .json
    python generator/bin/editor_datos.py --empaquetar # salida/editor/index.html: la página con todo dentro (un solo archivo)

La página carga los datos con `<script src="../datos/generados/editor-datos.js">` (define `window.DATOS_EDITOR`), su
estilo de `editor.css` y su lógica de los módulos de `editor/js/`. `--empaquetar` los incrusta en una copia para publicarla donde
solo cabe un HTML (como un Artifact).

Por cada movimiento, `--sprites` escribe un sprite JPG (miniaturas 80×560 de cada plantilla, para la rejilla) y un
JSON con las escenas en vectores (la vista exacta y nítida del editor). Son el fondo que dibuja
`editor.renderizar_receta` para cada plantilla, sin texto. No se versionan (los genera la CI); sin ellos la página
usa una vista aproximada.
"""
import _arranque  # noqa: F401
import argparse
import sys

from datos_editor.miniaturas import SPRITES, sprites
from datos_editor.pagina import comprobar, corta, empaquetar, escribir_datos
from nucleo.rutas import taxonomia


def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("--comprobar", action="store_true")
    ap.add_argument("--sprites", action="store_true", help="dibuja los sprites de las plantillas en editor/plantillas/")
    ap.add_argument("--empaquetar", action="store_true", help="escribe salida/editor/index.html con todo incrustado")
    ap.add_argument("--movimiento", action="append", help="con --sprites, solo ese movimiento (se puede repetir)")
    args = ap.parse_args(argv)
    if args.sprites:
        desconocidos = sorted(set(args.movimiento or ()) - {m["id"] for m in taxonomia()["movimientos"]})
        if desconocidos:
            ap.error(f"no hay movimientos con id {', '.join(desconocidos)}")
        print(f"sprites: {len(sprites(args.movimiento))} movimientos en {corta(SPRITES)}/")
        return 0
    return empaquetar() if args.empaquetar else comprobar() if args.comprobar else escribir_datos()


if __name__ == "__main__":
    sys.exit(main())
