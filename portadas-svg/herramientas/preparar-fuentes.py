#!/usr/bin/env python3
"""Prepara las fuentes que se incrustan en los SVG y mide sus letras.

Es una herramienta de desarrollo. El generador en PHP no la necesita para correr: solo lee lo que esta produce,

  fuentes/woff2/*.woff2  las fuentes cortadas en trozos por alfabeto (un archivo por cara y trozo),
  fuentes/contornos/*.json.gz  el contorno de cada letra de cada trozo (comprimido), para la salida con el texto a trazos,
  datos/tablas/indice-de-fuentes.json  qué letras trae cada trozo (un `unicode-range` por archivo),
  datos/tablas/anchos.json  el ancho de cada letra, para medir el texto sin un navegador.

Hay que volver a correrla solo si cambian las fuentes o los pesos que usan las plantillas.

    pip install -r herramientas/requirements.txt
    npm pack @fontsource-variable/source-serif-4@5.3.1 @fontsource-variable/inter@5.3.0
    # se extraen los dos .tgz y se pasa la carpeta con sus `files/` juntos, o una que los reúna
    python3 herramientas/preparar-fuentes.py carpeta/con/los/woff2

Las fuentes de partida son variables en el eje de peso (wght) y vienen cortadas por alfabeto. De cada una se
fija el peso que usan las plantillas (queda una fuente estática, mucho más ligera) y el trozo latino se
parte en dos: las letras básicas (U+0020–007E), que casi todo texto usa, y el resto. Cada pieza de la
cubierta incrusta solo los trozos que sus textos necesitan.

No se tiene en cuenta el kerning (el ajuste entre pares de letras) al medir: casi siempre acorta una línea
uno o dos por ciento, así que la medida sale igual o algo mayor que la de un navegador, no menor.
"""

import sys
from pathlib import Path

from comun import FUENTES_WOFF2, UNIDADES
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from salida_de_fuentes import escribir_tablas, guardar, preparar_carpetas, recortar
from trozos_de_fuente import FAMILIAS, TROZOS, contornos, letras_del_trozo, rangos


# familia -> prefijo de los archivos de origen, y las caras (estilo, peso) que usan las plantillas
FAMILIAS = {
    "serif": {"prefijo": "source-serif-4", "caras": [("normal", 400), ("italic", 400)]},
    "sans": {"prefijo": "inter", "caras": [("normal", 400), ("normal", 700)]},
}

# Trozos, en orden de prioridad: una letra va solo en el primero que la tiene. «latin» se parte en dos.
def main() -> int:
    if len(sys.argv) != 2:
        print(__doc__, file=sys.stderr)
        return 2
    origen = Path(sys.argv[1])
    preparar_carpetas()

    indice: dict = {}
    anchos: dict = {"unidades": UNIDADES, "caras": {}}
    for familia, datos in FAMILIAS.items():
        indice[familia] = {}
        anchos["caras"][familia] = {}
        for estilo, peso in datos["caras"]:
            usados: set[int] = set()
            tabla: dict[str, int] = {}
            lista = []
            for trozo, subconjunto in TROZOS:
                ruta = origen / f"{datos['prefijo']}-{subconjunto}-wght-{estilo}.woff2"
                if not ruta.exists():
                    print(f"falta {ruta.name}: se salta {familia} {estilo} {peso} {trozo}", file=sys.stderr)
                    continue
                fuente = TTFont(ruta, recalcTimestamp=False)
                fija = instantiateVariableFont(fuente, {"wght": peso}, inplace=False)
                disponibles = letras_del_trozo(fija, trozo, usados)
                if not disponibles:
                    continue

                recortar(fija, disponibles)
                nombre = f"{familia}-{estilo}-{peso}-{trozo}.woff2"
                cmap = fija.getBestCmap()
                hmtx = fija["hmtx"]
                por_em = fija["head"].unitsPerEm
                guardar(fija, disponibles, nombre, cmap, por_em)

                for codigo in sorted(disponibles):
                    if codigo in cmap:
                        tabla[str(codigo)] = round(hmtx[cmap[codigo]][0] * UNIDADES / por_em)
                presentes = sorted(c for c in disponibles if c in cmap)
                usados |= set(presentes)
                lista.append({"archivo": nombre, "rangos": rangos(presentes)})
                print(f"{nombre}: {len(presentes)} letras, {(FUENTES_WOFF2 / nombre).stat().st_size} bytes", file=sys.stderr)

            minusculas = [tabla[str(ord(c))] for c in "abcdefghijklmnopqrstuvwxyz"]
            indice[familia].setdefault(estilo, {})[str(peso)] = lista
            anchos["caras"][familia].setdefault(estilo, {})[str(peso)] = {
                "promedio": round(sum(minusculas) / len(minusculas)),
                "anchos": tabla,
            }

    escribir_tablas(indice, anchos)
    total = sum(f.stat().st_size for f in FUENTES_WOFF2.glob("*.woff2"))
    print(f"fuentes/woff2/: {total} bytes en total", file=sys.stderr)
    return 0


if __name__ == "__main__":
    sys.exit(main())
