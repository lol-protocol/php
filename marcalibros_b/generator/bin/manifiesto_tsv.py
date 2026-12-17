#!/usr/bin/env python3
"""Genera marcalibros_b/manifiesto.tsv: una fila por archivo versionado, con qué es, líneas, lenguaje, calidad y banderas.

    python generator/bin/manifiesto_tsv.py             # lo reescribe
    python generator/bin/manifiesto_tsv.py --comprobar # sale con 1 si lo guardado no coincide con los archivos
"""
import _arranque  # noqa: F401
import argparse
import sys

from inventario import texto_del_manifiesto
from inventario.tsv import MANIFIESTO, escribir_tsv


def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("--comprobar", action="store_true", help="falla si manifiesto.tsv no está al día")
    args = ap.parse_args(argv)
    if args.comprobar:
        if not MANIFIESTO.exists() or MANIFIESTO.read_text(encoding="utf-8") != texto_del_manifiesto():
            print("manifiesto.tsv no está al día: corre `python generator/bin/manifiesto_tsv.py`", file=sys.stderr)
            return 1
        print("manifiesto.tsv al día")
        return 0
    escribir_tsv()
    print(f"manifiesto: {MANIFIESTO.name} escrito")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
