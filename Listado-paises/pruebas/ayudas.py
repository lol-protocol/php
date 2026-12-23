"""Ayudas comunes de las pruebas: rutas del proyecto, rutas temporales y escritura de CSV."""
import shutil
import tempfile
from pathlib import Path

from listado.comun import escribir_filas
from listado.rutas import Rutas

RUTAS = Rutas()


def rutas_temporales(prueba):
    """Rutas de un proyecto vacío con la misma estructura de carpetas, que se borra al terminar la prueba."""
    carpeta = Path(tempfile.mkdtemp())
    prueba.addCleanup(shutil.rmtree, carpeta)
    rutas = Rutas(carpeta)
    rutas.crear_carpetas()
    return rutas


def proyecto_con_los_csv(prueba):
    """Rutas temporales con una copia de los tres CSV que valida generar_tabla."""
    rutas = rutas_temporales(prueba)
    for nombre in ("paises", "paises_pos", "niveles_lenguas"):
        shutil.copy(getattr(RUTAS, nombre), getattr(rutas, nombre))
    return rutas


def escribir_serie(ruta, filas, columnas=("codigo", "anio", "poblacion")):
    """escribir_filas con las columnas de poblacion_larga.csv por defecto."""
    escribir_filas(ruta, columnas, filas)
