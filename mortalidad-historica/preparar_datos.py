#!/usr/bin/env python3
"""Arma datos/esperanza_vida.csv, datos/londres_muertes.csv y datos/paises.csv a partir de las fuentes que
baja descargar_fuentes.py y de Listado-paises/.

  python3 preparar_datos.py --fuentes fuentes [--codigos RUTA] [--paises RUTA]

Qué escribe en esperanza_vida.csv (una fila por país, década, sexo y edad; la década es el promedio de sus 10 años, y se
descarta si falta alguno):

- Edad 0, sexo T, 1800 a 2009: esperanza de vida al nacer de Gapminder (hasta 1949) y de la ONU, revisión
  2017 (desde 1950), tal como la reúne Our World in Data.
- Edad 5, sexo T, 1800 a 2009: esperanza restante y supervivencia hasta los 5 años, **derivadas** de la
  esperanza al nacer y de la mortalidad de 0 a 5 años de Gapminder (ver `esperanza_a_los_5`).
- Edad 0, sexos M y F, 1950 a 2009: esperanza al nacer por sexo de Gapminder (ONU).
- Edades 15, 30, 45 y 60, sexo T, 1800 a 2009: esperanza restante y supervivencia **modeladas** (modelo
  log-cuadrático de Wilmoth et al., ver modelo.py) desde la esperanza al nacer y la mortalidad de 0 a 5 años.
  Cuando el modelo no puede cuadrar las dos (no hay un k que dé esa e0 con esa 5q0), la fila no se escribe.

También escribe `londres_muertes.csv` (muertes por año en Londres, 1629-1902) y `paises.csv` (código,
nombre y región de cada país), y comprueba que las cifras de cólera de `epidemias.csv` sean las de la fuente.

Los países salen de `codigos_iso.csv` y `paises.csv` de Listado-paises (se leen solo aquí, al rehacer los
datos; las pruebas y la CI no las necesitan). Un nombre o código de las fuentes que no sea un país de esa tabla ni
esté en las listas de omitidos de este archivo hace fallar el script: un país no se pierde en silencio.
Solo biblioteca estándar.
"""
import argparse
import csv
import sys
from pathlib import Path
import modelo
from comun import DATOS, leer_csv
from preparar_constantes import AQUI, EDADES_DEL_MODELO
from preparar_construir import construir
from preparar_historicos import comprobar_colera, comprobar_omim, construir_inglaterra, construir_londres, construir_paises
from preparar_lectores import _filas, leer_coeficientes, leer_gapminder, leer_owid, leer_riley, leer_riley_regiones
from preparar_constantes import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_alias import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_series import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_lectores import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_bandas import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_construir import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_historicos import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from preparar_lectores import _alfa2_por_nombre  # noqa: F401
from preparar_lectores import _alfa2_por_alfa3  # noqa: F401
from preparar_bandas import _atributos  # noqa: F401
from preparar_bandas import _extremos  # noqa: F401
from preparar_bandas import _esquinas  # noqa: F401


def _escribir(nombre, filas):
    columnas = leer_csv(DATOS / f"{nombre}.csv")[0]
    with (DATOS / f"{nombre}.csv").open("w", encoding="utf-8", newline="") as salida:
        escritor = csv.writer(salida)
        escritor.writerow(columnas)
        escritor.writerows(filas)


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--fuentes", required=True, type=Path, help="carpeta con lo que bajó descargar_fuentes.py")
    parser.add_argument("--codigos", type=Path, default=AQUI.parent / "Listado-paises" / "codigos_iso.csv",
                        help="codigos_iso.csv de Listado-paises (por omisión, el de la carpeta vecina)")
    parser.add_argument("--paises", type=Path, default=AQUI.parent / "Listado-paises" / "paises.csv",
                        help="paises.csv de Listado-paises (por omisión, el de la carpeta vecina)")
    args = parser.parse_args(argv)
    for ruta in (args.codigos, args.paises):
        if not ruta.exists():
            raise SystemExit(f"Falta {ruta}: para rehacer los datos hace falta Listado-paises/ al lado.")
    codigos = _filas(args.codigos)
    f = args.fuentes
    coeficientes = []
    for sexo, sufijo, objeto in (("T", "b", "fitted_logquad_b"), ("F", "f", "fitted_logquad_f"), ("M", "m", "fitted_logquad_m")):
        coeficientes += leer_coeficientes(f / f"modelo-logcuadratico-{sufijo}.rda", sexo, objeto)
    _escribir("modelo_logcuadratico", coeficientes)
    modelo.coeficientes.cache_clear()
    filas = construir(
        leer_owid(f / "esperanza-larga-owid.csv", codigos),
        leer_gapminder(f / "mortalidad-0-5-gapminder.csv", "country",
                       "child_mortality_0_5_year_olds_dying_per_1000_born", codigos),
        leer_gapminder(f / "esperanza-mujeres-gapminder.csv", "geo", "life_expectancy_female", codigos),
        leer_gapminder(f / "esperanza-hombres-gapminder.csv", "geo", "life_expectancy_male", codigos),
        edades_modelo=EDADES_DEL_MODELO,
        riley=leer_riley(f / "esperanza-riley-clio-owid.csv", codigos),
        riley_regiones=leer_riley_regiones(f / "esperanza-riley-clio-owid.csv"),
    )
    comprobar_colera(f / "colera-gran-bretana-owid.csv", _filas(DATOS / "epidemias.csv"))
    comprobar_omim(f / "mondo-edit.obo", _filas(DATOS / "hereditarias.csv"))
    _escribir("esperanza_vida", filas)
    print(f"esperanza_vida.csv: {len(filas)} filas, {len({fila[0] for fila in filas})} países; "
          f"sin edades modeladas en {len(construir.sin_modelo)} décadas de país (el modelo no cuadra e0 con 5q0).")
    londres = construir_londres(f / "muertes-londres-owid.csv")
    _escribir("londres_muertes", londres)
    print(f"londres_muertes.csv: {len(londres)} años.")
    inglaterra = construir_inglaterra(f / "tasas-inglaterra-owid.csv")
    _escribir("inglaterra_tasas", inglaterra)
    print(f"inglaterra_tasas.csv: {len(inglaterra)} años.")
    paises = construir_paises(args.paises)
    _escribir("paises", paises)
    print(f"paises.csv: {len(paises)} países.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
