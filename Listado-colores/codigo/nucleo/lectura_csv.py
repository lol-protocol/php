"""Lectura de los CSV de datos: la cabecera debe ser la esperada y ninguna fila puede tener campos de más o de menos."""
import csv
import sys

from md import exportables


def filas_de(lector, ruta):
    """Las filas de un DictReader. Sale con error si alguna tiene más o menos campos que la cabecera.

    DictReader descarta en silencio los campos que sobran (por ejemplo, tras una coma sin comillas
    dentro de un texto, que además desplaza las columnas) y rellena con None los que faltan.
    """
    filas = []
    for fila in lector:
        if None in fila or None in fila.values():
            sys.exit(f"{ruta.name} línea {lector.line_num}: debe tener {len(lector.fieldnames)} campos, como la cabecera")
        filas.append(fila)
    return filas


def leer(ruta, columnas):
    """Las filas de un CSV de datos como diccionarios. Sale con error si su cabecera no es `columnas`."""
    with ruta.open(encoding="utf-8", newline="") as f:
        lector = csv.DictReader(f)
        if lector.fieldnames != columnas:
            sys.exit(f"{ruta.name}: cabecera inesperada {lector.fieldnames}")
        return filas_de(lector, ruta)


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
