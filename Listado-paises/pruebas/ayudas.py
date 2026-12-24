"""Ayudas comunes de las pruebas: rutas del proyecto, rutas temporales y escritura de CSV."""
import shutil
import tempfile
from pathlib import Path

from listado.comun import escribir_filas, filas_csv
from listado.rutas import Rutas

RUTAS = Rutas()


def rutas_temporales(prueba, *copiar):
    """Rutas de un proyecto vacío con la misma estructura de carpetas, que se borra al terminar la prueba.
    `copiar` son los nombres (de Rutas) de los archivos del proyecto que se copian ahí."""
    carpeta = Path(tempfile.mkdtemp())
    prueba.addCleanup(shutil.rmtree, carpeta)
    rutas = Rutas(carpeta)
    rutas.crear_carpetas()
    for nombre in copiar:
        shutil.copy(getattr(RUTAS, nombre), getattr(rutas, nombre))
    return rutas


def proyecto_con_los_csv(prueba):
    """Rutas temporales con una copia de los tres CSV que valida generar_tabla."""
    return rutas_temporales(prueba, "paises", "paises_pos", "niveles_lenguas")


def por_clave(ruta, columna="codigo"):
    """Las filas de un CSV por el valor de una columna que las identifica: por defecto, el código del país."""
    return {f[columna]: f for f in filas_csv(ruta)}


def escribir_serie(ruta, filas, columnas=("codigo", "anio", "poblacion")):
    """escribir_filas con las columnas de poblacion_larga.csv por defecto."""
    escribir_filas(ruta, columnas, filas)
