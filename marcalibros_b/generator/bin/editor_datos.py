#!/usr/bin/env python3
"""Mantiene al día los datos que `editor/index.html` copia del generador (catálogo de plantillas, paletas, franja
de texto, tonos, contraste mínimo, velos y límites de subida), para que la vista previa y el servidor no diverjan.

    python generator/bin/editor_datos.py              # reescribe datos/generados/editor-datos.js
    python generator/bin/editor_datos.py --comprobar  # sale con error si ese archivo (o su enlace en la página) no está al día
    python generator/bin/editor_datos.py --sprites    # escribe editor/plantillas/<movimiento>.jpg y .json
    python generator/bin/editor_datos.py --empaquetar # salida/editor/index.html: la página con los datos dentro (un solo archivo)

La página los carga con `<script src="../datos/generados/editor-datos.js">`, que define `window.DATOS_EDITOR`.
`--empaquetar` los incrusta en una copia para publicarla donde solo cabe un HTML (como un Artifact).

Por cada movimiento, `--sprites` escribe un sprite JPG (miniaturas 80×560 de cada plantilla, para la rejilla) y un
JSON con las escenas en vectores (la vista exacta y nítida del editor). Son el fondo que dibuja
`editor.renderizar_receta` para cada plantilla, sin texto. No se versionan (los genera la CI); sin ellos la página
usa una vista aproximada.
"""
import _arranque  # noqa: F401
import argparse
import json
import shutil
import sys
from nucleo.escena import CELDA_REVISION  # noqa: F401
from nucleo.rutas import GENERADOS, SALIDA
from datos_editor.contenido import CLAVES, COLUMNAS, PALETAS_EDITOR, RAIZ, manifiesto_del_editor, catalogo, datos  # noqa: F401
from datos_editor.miniaturas import SPRITES, escena_compacta, sprites

PAGINA = RAIZ / "editor" / "index.html"
DATOS_JS = GENERADOS / "editor-datos.js"
ENLACE = '<script src="../datos/generados/editor-datos.js"></script>'
PAQUETE = SALIDA / "editor"
CABECERA = ("// Generado por generator/bin/editor_datos.py: no se edita a mano.\n"
            "// Lo que editor/index.html copia del generador (franja, tonos, paletas, límites y catálogo de plantillas).\n")


def _corta(ruta):
    """La ruta relativa a la raíz de marcalibros_b (o tal cual, si cae fuera: en las pruebas, un directorio temporal)."""
    return ruta.relative_to(RAIZ) if ruta.is_relative_to(RAIZ) else ruta


def contenido_js():
    """El texto de `datos/generados/editor-datos.js`: la cabecera y `window.DATOS_EDITOR = {…};`."""
    return f"{CABECERA}window.DATOS_EDITOR = {json.dumps(datos(), ensure_ascii=False, indent=2)};\n"


def pagina_autocontenida(texto_pagina, texto_js):
    """La página con el enlace al `.js` sustituido por su contenido, y con `<!DOCTYPE html>`."""
    if ENLACE not in texto_pagina:
        raise ValueError(f"la página no enlaza los datos ({ENLACE})")
    pagina = texto_pagina.replace(ENLACE, f"<script>\n{texto_js}</script>", 1)
    return pagina if pagina.lstrip().lower().startswith("<!doctype") else "<!DOCTYPE html>\n" + pagina


def empaquetar():
    """Escribe `salida/editor/index.html` (autocontenida) y copia `editor/plantillas/` si ya está generada."""
    PAQUETE.mkdir(parents=True, exist_ok=True)
    destino = PAQUETE / "index.html"
    destino.write_text(pagina_autocontenida(PAGINA.read_text(encoding="utf-8"), contenido_js()), encoding="utf-8")
    if SPRITES.is_dir():
        shutil.copytree(SPRITES, PAQUETE / SPRITES.name, dirs_exist_ok=True)
    print(f"{_corta(destino)} escrito" + ("" if SPRITES.is_dir() else " (sin plantillas/: corre --sprites antes)"))
    return 0


def comprobar():
    problemas = []
    if not DATOS_JS.is_file() or DATOS_JS.read_text(encoding="utf-8") != contenido_js():
        problemas.append(f"{_corta(DATOS_JS)} no está al día con el generador")
    if ENLACE not in PAGINA.read_text(encoding="utf-8"):
        problemas.append(f"{_corta(PAGINA)} no enlaza los datos ({ENLACE})")
    for problema in problemas:
        print(problema + ": ejecuta python generator/bin/editor_datos.py")
    if not problemas:
        print(f"{_corta(DATOS_JS)} al día")
    return 1 if problemas else 0


def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("--comprobar", action="store_true")
    ap.add_argument("--sprites", action="store_true", help="dibuja los sprites de las plantillas en editor/plantillas/")
    ap.add_argument("--empaquetar", action="store_true", help="escribe salida/editor/index.html con los datos incrustados")
    ap.add_argument("--movimiento", action="append", help="con --sprites, solo ese movimiento (se puede repetir)")
    args = ap.parse_args(argv)
    if args.sprites:
        hechos = sprites(args.movimiento)
        print(f"sprites: {len(hechos)} movimientos en {_corta(SPRITES)}/")
        return 0
    if args.empaquetar:
        return empaquetar()
    if args.comprobar:
        return comprobar()
    nuevo = contenido_js()
    ya = DATOS_JS.is_file() and DATOS_JS.read_text(encoding="utf-8") == nuevo
    DATOS_JS.parent.mkdir(parents=True, exist_ok=True)
    DATOS_JS.write_text(nuevo, encoding="utf-8")
    print(f"{_corta(DATOS_JS)} " + ("ya estaba al día" if ya else "actualizado"))
    return 0


if __name__ == "__main__":
    sys.exit(main())
