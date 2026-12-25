#!/usr/bin/env python3
"""Busca candidatos de Project Gutenberg para cada autor de la taxonomía (API Gutendex).

No modifica taxonomia.yaml: escribe salida/revision/gutenberg-candidatos.md con los
resultados (id, título, idiomas, autores con fechas) para decidir a mano qué ids se
marcan como `verificado`. Requiere acceso de red a gutendex.com.

    python generator/bin/verificar_gutenberg.py [--movimiento romanticismo]
    python generator/bin/verificar_gutenberg.py --csv    # prellena salida/revision/gutenberg-prellenado.csv

Con `--csv` además prerrellena, para `gutenberg_manual.py aplicar`, los ids que Gutendex da sin ambigüedad (ver
`prellenar`): se mira el CSV (la columna `nota` dice de dónde sale cada fila) y se aplica con
`python generator/bin/gutenberg_manual.py aplicar salida/revision/gutenberg-prellenado.csv`.
"""
import _arranque  # noqa: F401
import argparse

from busqueda_gutenberg.consulta import informe
from busqueda_gutenberg.prellenado import prellenar
from csv_gutenberg.lista import escribir_csv
from nucleo.piezas import recorrer_autores
from nucleo.rutas import RAIZ, SALIDA, taxonomia


def main(argv=None):
    ap = argparse.ArgumentParser()
    ap.add_argument("--movimiento")
    ap.add_argument("--csv", action="store_true", help="prellena salida/revision/gutenberg-prellenado.csv")
    args = ap.parse_args(argv)
    config = taxonomia()
    if args.movimiento and not any(recorrer_autores(config, args.movimiento)):
        ap.error(f"no hay movimientos con id '{args.movimiento}'")
    if args.csv:
        destino = SALIDA / "revision" / "gutenberg-prellenado.csv"
        filas = prellenar(config, movimiento=args.movimiento)
        escribir_csv(filas, destino)
        hechas = sum(1 for f in filas if f["estado"])
        print(f"escrito {destino.relative_to(RAIZ)}: {hechas} de {len(filas)} filas prellenadas; revísalo y aplícalo con "
              f"python generator/bin/gutenberg_manual.py aplicar {destino.relative_to(RAIZ)}")
        return
    salida = SALIDA / "revision" / "gutenberg-candidatos.md"
    salida.parent.mkdir(parents=True, exist_ok=True)
    salida.write_text(informe(config, args.movimiento), encoding="utf-8")
    print(f"escrito {salida.relative_to(RAIZ)}")


if __name__ == "__main__":
    main()
