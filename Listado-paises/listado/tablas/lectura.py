"""Lectura de los CSV con su encabezado verificado."""
import sys
from collections import Counter

from listado.comun import filas_csv, leer_csv
from listado.rutas import RUTAS
from listado.tablas.formato import numero


def leer(ruta, columnas):
    encabezado, filas = leer_csv(ruta)
    if encabezado != columnas:
        sys.exit(f"Encabezado inesperado en {ruta.name}: {encabezado}")
    return list(enumerate(filas, start=2))


def anios_tipicos(ruta=RUTAS.datos_detalle):
    """columna -> año más frecuente en datos_detalle.csv: el que vale para casi todos los países.

    Los encabezados lo usan en vez de repetir los años de preparar_datos.py.
    """
    por_columna = {}
    for f in filas_csv(ruta):
        por_columna.setdefault(f["columna"], Counter())[f["anio"]] += 1
    return {columna: int(cuenta.most_common(1)[0][0]) for columna, cuenta in por_columna.items()}


def leer_banda(ruta):
    """codigo -> (mínimo, máximo) de nacidos en millones, de la banda de poblacion_historica_detalle.csv."""
    if not ruta.exists():
        return {}
    return {f["codigo"]: (numero(f["minimo_millones"]), numero(f["maximo_millones"])) for f in filas_csv(ruta)}
