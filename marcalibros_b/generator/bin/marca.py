#!/usr/bin/env python3
"""Línea de marca de Plataforma POS y Marcalibros (marca/).

Símbolo de Marcalibros: una tira vertical 1:7 con un paisaje mínimo (las mismas paletas que
los marcalibros). Símbolo de Plataforma POS: un libro abierto con esa tira como cinta del
lomo. Todo sale de este script, determinista, sin dependencias nuevas (usa el paquete texto/ para el
texto vectorial).

    python generator/bin/marca.py          # SVG en marca/
    python generator/bin/marca.py --png    # además, PNG de los previews sociales (necesita Chromium)

Salida: marca/brand-tokens.yaml, logos/, iconos/, estados-vacios/, cabeceras/, previews/.
"""
import _arranque  # noqa: F401
import argparse

import yaml

from identidad.colores import MIN_ACENTO, tokens  # noqa: E402, F401
from identidad.iconos import ICONOS, icono, sprite  # noqa: E402
from identidad.logos import logo_horizontal, logo_simbolo_marcalibros, logo_simbolo_plataforma  # noqa: E402
from identidad.pantallas import CABECERAS, PREVIEWS, cabecera, estado, preview  # noqa: E402
from construccion.navegador import rasterizar_svg  # noqa: E402
from nucleo.rutas import RAIZ  # noqa: E402



CARPETA_MARCA = RAIZ / "marca"


def todo():
    """Diccionario ruta relativa → contenido."""
    out = {"brand-tokens.yaml": yaml.safe_dump(tokens(), allow_unicode=True, sort_keys=False)}
    out["logos/marcalibros-simbolo.svg"] = logo_simbolo_marcalibros()
    out["logos/plataforma-pos-simbolo.svg"] = logo_simbolo_plataforma()
    for v in ("marcalibros", "plataforma-pos"):
        out[f"logos/{v}-horizontal.svg"] = logo_horizontal("marcalibros" if v == "marcalibros" else "plataforma")
        out[f"logos/{v}-horizontal-oscuro.svg"] = logo_horizontal("marcalibros" if v == "marcalibros" else "plataforma", claro=False)
    for n in ICONOS:
        out[f"iconos/{n}.svg"] = icono(n)
    out["iconos/sprite.svg"] = sprite()
    for n in ("biblioteca-vacia", "sin-resultados", "sin-conexion", "sin-marcas"):
        out[f"estados-vacios/{n}.svg"] = estado(n)
    for n in CABECERAS:
        out[f"cabeceras/{n}.svg"] = cabecera(n)
    for n in PREVIEWS:
        out[f"previews/{n}.svg"] = preview(n)
    return out


def a_png(svg, destino, w, h):
    rasterizar_svg(svg, w, h).save(destino, optimize=True)


def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("--png", action="store_true", help="exporta los previews sociales a PNG con Chromium")
    args = ap.parse_args(argv)
    piezas = todo()
    for ruta, contenido in piezas.items():
        destino = CARPETA_MARCA / ruta
        destino.parent.mkdir(parents=True, exist_ok=True)
        destino.write_text(contenido, encoding="utf-8")
    if args.png:
        for n in PREVIEWS:
            a_png(CARPETA_MARCA / f"previews/{n}.svg", CARPETA_MARCA / f"previews/{n}.png", 1200, 630)
    print(f"marca: {len(piezas)} archivos en {CARPETA_MARCA.relative_to(RAIZ)}/")


if __name__ == "__main__":
    main()
