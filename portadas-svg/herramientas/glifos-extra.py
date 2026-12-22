#!/usr/bin/env python3
"""Saca de una fuente tuya los contornos de las letras que las fuentes del proyecto no tienen.

Es una herramienta de desarrollo. Las fuentes incluidas cubren el latín, el griego y el cirílico; para un título
en chino, japonés, hebreo u otro alfabeto no hay fuente. En vez de meter fuentes enormes en el repositorio, este
script toma una fuente que ya tengas (por ejemplo Noto Sans CJK, con licencia libre) y guarda solo los contornos de
las letras que tus libros usan. El generador los usa con `--trazos` y con ellos mide el texto:

    pip install -r herramientas/requirements.txt
    python3 herramientas/glifos-extra.py NotoSansTC-Regular.otf mis-glifos.json --texto "道德經"
    python3 herramientas/glifos-extra.py NotoSansTC-Regular.otf mis-glifos.json --lista libros.csv
    php bin/generar.php --lista=libros.csv --trazos --extra=carpeta/con/mis-glifos

`--lista` lee un CSV (o un JSON) de libros y toma las letras que faltan en los textos. `--extra` es la carpeta
donde está el .json; sin esa opción se busca en `datos/extra/`. Puedes dejar varios .json en la carpeta, uno
por alfabeto. El .json no se sube al repositorio si la licencia de tu fuente no lo permite.

No hace falta correrlo con texto en latín, griego o cirílico: de eso se encargan las fuentes del proyecto.

Hay alfabetos cuyas letras cambian de forma según las vecinas (árabe, devanagari) o se escriben de derecha a
izquierda (hebreo, árabe). Para esos, con `--formas`, en lugar de guardar letra a letra se guarda **cada palabra ya
compuesta** por HarfBuzz (el motor que usan los navegadores): sus letras en su sitio y con la forma que les toca.
El generador pone esas palabras tal cual (y las líneas escritas solo con palabras de derecha a izquierda las invierte):

    pip install -r herramientas/requirements.txt
    python3 herramientas/glifos-extra.py NotoSansArabic-Regular.otf datos/extra/arabe.formas.json --formas --lista libros.csv

El archivo se llama `*.formas.json`. Una palabra que no esté en él no se dibuja, así que hay que volver a correr el
script cuando cambien los textos.
"""

import argparse
import csv
import json
import re
import sys
import unicodedata
from pathlib import Path

from comun import UNIDADES, contorno_svg
from fontTools.ttLib import TTFont
from formas_harfbuzz import formas
from textos_de_libros import cubiertas, letras_de, nucleo



def main() -> int:
    ap = argparse.ArgumentParser(description="Saca de una fuente los contornos de las letras que faltan.")
    ap.add_argument("fuente", type=Path, help="archivo de fuente (.otf, .ttf, .woff2)")
    ap.add_argument("salida", type=Path, help="archivo .json que se escribe")
    ap.add_argument("--formas", action="store_true", help="guardar palabras compuestas con HarfBuzz, para árabe, hebreo, devanagari…")
    origen = ap.add_mutually_exclusive_group(required=True)
    origen.add_argument("--texto", help="las letras que hacen falta")
    origen.add_argument("--lista", type=Path, help="un CSV o JSON de libros del que se toman las letras")
    args = ap.parse_args()

    texto = args.texto if args.texto is not None else letras_de(args.lista)
    ya_estan = cubiertas()
    if args.formas:
        # Se compone el núcleo de cada palabra: el generador separa los signos que se le peguen.
        palabras = sorted({nucleo(p) for p in re.split(r"\s+", texto) if any(ord(c) >= 0x20 and ord(c) not in ya_estan for c in p)} - {""})
        fuente = TTFont(args.fuente, recalcTimestamp=False)
        cmap = fuente.getBestCmap()
        # Una palabra de otro alfabeto no es de esta fuente: se deja para la fuente que le toque.
        palabras = [p for p in palabras if any(ord(c) in cmap for c in p if not unicodedata.category(c)[0] in "PSZ")]
        resultado, sin_forma = formas(fuente, palabras)
        args.salida.write_text(json.dumps(resultado, separators=(",", ":"), ensure_ascii=False) + "\n", encoding="utf-8")
        print(f"{len(resultado)} palabras escritas en {args.salida} ({args.salida.stat().st_size} bytes)", file=sys.stderr)
        if sin_forma:
            print(f"la fuente no puede componer: {' '.join(sin_forma)}", file=sys.stderr)
        return 0

    pedidas = sorted({ord(c) for c in texto if ord(c) >= 0x20 and ord(c) not in ya_estan})

    fuente = TTFont(args.fuente, recalcTimestamp=False)
    cmap = fuente.getBestCmap()
    glifos = fuente.getGlyphSet()
    por_em = fuente["head"].unitsPerEm
    escala = UNIDADES / por_em
    resultado: dict[str, list] = {}
    faltan = []
    for codigo in pedidas:
        if codigo not in cmap:
            faltan.append(chr(codigo))
            continue
        nombre = cmap[codigo]
        resultado[str(codigo)] = [round(fuente["hmtx"][nombre][0] * escala), contorno_svg(glifos, nombre, escala)]

    args.salida.write_text(json.dumps(resultado, separators=(",", ":"), ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"{len(resultado)} letras escritas en {args.salida} ({args.salida.stat().st_size} bytes)", file=sys.stderr)
    if faltan:
        print(f"la fuente no tiene: {''.join(faltan)}", file=sys.stderr)
    return 0


if __name__ == "__main__":
    sys.exit(main())
