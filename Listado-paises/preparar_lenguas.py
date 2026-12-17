#!/usr/bin/env python3
"""Mide los recursos de cada lengua y deriva de ahí su nivel y los IP de cada país.

Uso (desde esta carpeta; las rutas apuntan a copias locales de las fuentes, ver README.md):

    python3 preparar_lenguas.py --ud-stats ud-stats/ --ud-codigos codes_and_flags.yaml \\
        --masakhapos masakhane-pos/data/ --common-crawl languages.csv

Lee niveles_lenguas.csv (lengua y códigos ISO 639-3) y escribe en él:
    palabras_anotadas  palabras con etiqueta gramatical en Universal Dependencies (la
                       versión que fija descargar_fuentes) más las de MasakhaPOS, sumando todos
                       los códigos de la lengua
    treebanks_ud       número de treebanks de UD
    paginas_web_pct    porcentaje de páginas en la lengua en el rastreo CRAWL de Common Crawl
                       (vacío si Common Crawl no la detecta)
    nivel              listado.niveles.nivel_por_palabras(palabras_anotadas)

Y en paises_pos.csv, que dependen de esos niveles:
    indice_pos         el nivel más alto entre las lenguas del país
    indice_pos_local   el nivel de la primera lengua
    comentarios_pos    el prefijo «IP por <lengua> (mejor recurso listado).» si IP > IP local

ud-stats contiene el stats.xml de cada treebank, con el nombre del treebank
(UD_Spanish-AnCora.xml). Solo biblioteca estándar.
"""
import argparse

from listado.comun import escribir_dicts, leer_csv
from listado.lenguas.medicion import medir_lenguas, poner_ip
from listado.lenguas.recursos import CRAWL, leer_codigos_ud, paginas_web, palabras_masakhapos, palabras_ud
from listado.rutas import RUTAS


def escribir(ruta, columnas, filas):
    """@deprecated desde noviembre de 2026: usa comun.escribir_dicts, que comparten todos los scripts."""
    escribir_dicts(ruta, columnas, filas)


def main(argv=None, rutas=RUTAS):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    for nombre in ("ud-stats", "ud-codigos", "masakhapos", "common-crawl"):
        ap.add_argument(f"--{nombre}", required=True)
    args = ap.parse_args(argv)

    ud = palabras_ud(args.ud_stats, leer_codigos_ud(args.ud_codigos))
    masakha = palabras_masakhapos(args.masakhapos)
    web = paginas_web(args.common_crawl)
    if not web:
        raise SystemExit(f"{args.common_crawl} no tiene el rastreo {CRAWL}")

    columnas, lenguas = leer_csv(rutas.niveles_lenguas)
    niveles = medir_lenguas(lenguas, ud, masakha, web)
    escribir_dicts(rutas.niveles_lenguas, columnas, lenguas)

    columnas, paises = leer_csv(rutas.paises_pos)
    poner_ip(paises, niveles)
    escribir_dicts(rutas.paises_pos, columnas, paises)

    print(f"{len(lenguas)} lenguas; por nivel: "
          + ", ".join(f"{n}: {sum(1 for v in niveles.values() if v == n)}" for n in range(5, 0, -1)))


if __name__ == "__main__":
    main()
