#!/usr/bin/env python3
"""Busca candidatos de Project Gutenberg para cada autor de la taxonomía (API Gutendex).

No modifica taxonomia.yaml: escribe catalog/revision/gutenberg-candidatos.md con los
resultados (id, título, idiomas, autores con fechas) para decidir a mano qué ids se
marcan como `verificado`. Requiere acceso de red a gutendex.com.

    python generator/verificar_gutenberg.py [--movimiento romanticismo]
    python generator/verificar_gutenberg.py --csv    # prellena catalog/revision/gutenberg-prellenado.csv

Con `--csv` además prerrellena, para `gutenberg_manual.py aplicar`, los ids que Gutendex da sin ambigüedad (ver
`prellenar`): se mira el CSV (la columna `nota` dice de dónde sale cada fila) y se aplica con
`python generator/gutenberg_manual.py aplicar catalog/revision/gutenberg-prellenado.csv`.
"""
import argparse

import yaml
from busqueda_gutenberg.consulta import RAIZ, informe
from busqueda_gutenberg.prellenado import escribir_csv, prellenar

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--movimiento")
    ap.add_argument("--csv", action="store_true", help="prellena catalog/revision/gutenberg-prellenado.csv")
    args = ap.parse_args()
    config = yaml.safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    if args.csv:
        destino = RAIZ / "catalog" / "revision" / "gutenberg-prellenado.csv"
        filas = prellenar(config, movimiento=args.movimiento)
        escribir_csv(filas, destino)
        hechas = sum(1 for f in filas if f["estado"])
        print(f"escrito {destino.relative_to(RAIZ)}: {hechas} de {len(filas)} filas prellenadas; revísalo y aplícalo con "
              f"python generator/gutenberg_manual.py aplicar {destino.relative_to(RAIZ)}")
        return
    salida = RAIZ / "catalog" / "revision" / "gutenberg-candidatos.md"
    salida.parent.mkdir(parents=True, exist_ok=True)
    salida.write_text(informe(config, args.movimiento), encoding="utf-8")
    print(f"escrito {salida.relative_to(RAIZ)}")


if __name__ == "__main__":
    main()
