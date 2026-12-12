#!/usr/bin/env python3
"""Proyecta las fronteras de Natural Earth y escribe mapa_paises.csv, que usa la vista web.

Uso (desde esta carpeta; ver README.md, «Fuentes»):

    python3 preparar_mapa.py --natural-earth ne_50m_admin_0_countries.geojson

Proyección Equal Earth (Šavrič, Patterson y Jenny, 2018), en un lienzo de ANCHO de ancho. Cada
anillo se simplifica (Douglas-Peucker, TOLERANCIA en unidades del lienzo) y se escribe como un
trazado SVG con coordenadas de un decimal. La Antártida no se dibuja.

Escribe mapa_paises.csv: codigo (vacío para los territorios que no están en la tabla), trazado,
y x, y del centro del anillo más grande (la vista dibuja ahí un punto si el país es muy chico).
Los países que Natural Earth no tiene por separado se marcan solo con un punto (PUNTOS).
Solo biblioteca estándar.
"""
import argparse
import json
from pathlib import Path

from listado.comun import escribir_filas, filas_csv, lista
from listado.mapa.trazados import anillos_por_pais, filas_del_mapa
from listado.rutas import RUTAS


def main(argv=None, rutas=RUTAS):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--natural-earth", required=True)
    args = ap.parse_args(argv)

    nuestros = {fila["codigo"] for fila in filas_csv(rutas.codigos_iso)}
    datos = json.loads(Path(args.natural_earth).read_text(encoding="utf-8"))
    filas = filas_del_mapa(anillos_por_pais(datos, nuestros))

    escribir_filas(rutas.mapa, ["codigo", "trazado", "x", "y"], sorted(filas))
    faltan = sorted(nuestros - {fila[0] for fila in filas})
    print(f"mapa_paises.csv: {len(filas)} filas; países de la tabla sin mapa: {lista(faltan)}")


if __name__ == "__main__":
    main()
