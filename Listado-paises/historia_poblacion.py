#!/usr/bin/env python3
"""Estima la población histórica acumulada: cuántas personas han nacido en cada país.

    N = suma de P(t) x b(t) para cada año t, desde el primer punto de la serie hasta 2025

    P(t)  población del año t, interpolada entre los puntos de poblacion_larga.csv.
          Antes del primer punto vale 0; después del último, se mantiene el último valor.
          Entre dos puntos positivos la interpolación es geométrica (el crecimiento es
          aproximadamente exponencial); si uno de los dos es 0, es lineal.
    b(t)  tasa bruta de natalidad del año t, como fracción (40 por mil = 0,040): la de
          natalidad.csv si tiene el país y el año (desde 1800); si no, la de su época
          (natalidad_por_epoca).

Banda de incertidumbre: N se calcula también en cada escenario de ESCENARIOS_BANDA (natalidad x0,9 y
x1,1, 40 por mil fijo antes de 1800, una natalidad por región antes de 1800 que es un supuesto
propio (NATALIDAD_REGIONAL), y América sin el ajuste a Denevan de preparar_datos.py), y la banda va
del menor al mayor de todos.

Entradas (en datos/generados/; las genera preparar_datos.py, ver README.md):
    poblacion_larga.csv   codigo,anio,poblacion      puntos de una serie larga
    natalidad.csv         codigo,anio,tasa_por_mil   nacimientos por mil habitantes (opcional)
    ajuste_america.csv    codigo,hasta,factor        factor de Denevan aplicado hasta ese año (opcional)

Salidas: paises.csv (columna poblacion_historica_acumulada, en millones) y datos/generados/
poblacion_historica_detalle.csv (central, cada escenario y la banda).
Si falta poblacion_larga.csv, no hace nada.
"""
import argparse

from listado.comun import escribir_dicts, escribir_filas, leer_csv, lista
from listado.poblacion.calculo import ANIO_MINIMO_SERIE, COLUMNAS_BANDA, calcular
from listado.poblacion.entradas import cargar_ajuste, cargar_natalidad, cargar_puntos
from listado.rutas import RUTAS


def main(rutas=RUTAS):
    if not rutas.poblacion_larga.exists():
        print("Falta poblacion_larga.csv: no hay datos para calcular. paises.csv no cambia.")
        return
    columnas, filas = leer_csv(rutas.paises)
    detalle, sin_datos, incompletas = calcular(
        filas, cargar_puntos(rutas.poblacion_larga), cargar_natalidad(rutas.natalidad),
        cargar_ajuste(rutas.ajuste_america))

    escribir_dicts(rutas.paises, columnas, filas)
    escribir_filas(rutas.banda_nacidos, COLUMNAS_BANDA, detalle)
    print(f"{len(detalle)} países calculados; sin datos en la serie larga: {lista(sin_datos)}; "
          f"serie que termina antes de {ANIO_MINIMO_SERIE} (saltados): {lista(incompletas)}")


if __name__ == "__main__":
    argparse.ArgumentParser(description=__doc__.split("\n")[0]).parse_args()  # sin argumentos: falla si se pasa alguno
    main()
