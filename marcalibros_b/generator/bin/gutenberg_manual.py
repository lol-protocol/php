#!/usr/bin/env python3
"""Verificación de ids de Project Gutenberg a mano (cuando no hay red desde el entorno).

    python generator/bin/gutenberg_manual.py lista            # escribe REVISION-GUTENBERG.csv
    python generator/bin/gutenberg_manual.py aplicar FILE.csv # vuelca lo rellenado en datos/estaticos/catalogo/taxonomia.yaml

El CSV tiene una fila por autor (`pieza` vacía y `autor` con «movimiento/autor») y una por obra
(`pieza` = id de la pieza). Se rellenan solo `estado` (`verificado` o `no_disponible`) e `id`
(número de la URL gutenberg.org/ebooks/<id>; obligatorio con `verificado`, vacío con
`no_disponible`). Las filas sin `estado` no se tocan. `aplicar` edita solo esos bloques de la
taxonomía (el resto del archivo queda igual) y la valida antes de escribir.
"""
import _arranque  # noqa: F401
import argparse
import csv
import sys

from nucleo.rutas import RAIZ, cargar_yaml

from csv_gutenberg.aplicar import aplicar
from csv_gutenberg.lista import CAMPOS, CSV_LISTA, TAXONOMIA, filas

def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("orden", choices=["lista", "aplicar"])
    ap.add_argument("archivo", nargs="?")
    args = ap.parse_args(argv)
    if args.orden == "lista":
        config = cargar_yaml(TAXONOMIA)
        with open(CSV_LISTA, "w", newline="", encoding="utf-8") as f:
            w = csv.DictWriter(f, CAMPOS)
            w.writeheader()
            w.writerows(filas(config))
        print(f"{CSV_LISTA.relative_to(RAIZ)}: rellena `estado` e `id` y aplica con: aplicar <archivo>")
        return 0
    if not args.archivo:
        ap.error("indica el CSV rellenado")
    errores = aplicar(args.archivo)
    for e in errores:
        print("✗", e)
    if not errores:
        print("taxonomía actualizada; reconstruye con: python generator/bin/construir.py --all")
    return 1 if errores else 0


if __name__ == "__main__":
    sys.exit(main())
