"""Ayudas comunes de las pruebas: rutas del proyecto, rutas temporales y escritura de CSV."""
import csv
import shutil
import tempfile
from pathlib import Path

from listado.rutas import Rutas

RUTAS = Rutas()


def rutas_temporales(prueba):
    """Rutas de un proyecto vacío con la misma estructura de carpetas, que se borra al terminar la prueba."""
    carpeta = Path(tempfile.mkdtemp())
    prueba.addCleanup(shutil.rmtree, carpeta)
    rutas = Rutas(carpeta)
    rutas.crear_carpetas()
    return rutas


def escribir_serie(ruta, filas, columnas=("codigo", "anio", "poblacion")):
    with ruta.open("w", encoding="utf-8", newline="") as f:
        escritor = csv.writer(f)
        escritor.writerow(columnas)
        escritor.writerows(filas)
