"""Carga de las pruebas: el generador, las rutas reales y los CSV reales (de los que cada prueba toma una copia)."""
import atexit
import contextlib
import copy
import csv
import hashlib
import importlib.util
import io
import json
import re
import shutil
import sqlite3
import subprocess
import sys
import tempfile
import unicodedata
import unittest
from pathlib import Path
from unittest import mock

AQUI = Path(__file__).resolve().parent.parent  # la carpeta del proyecto
sys.dont_write_bytecode = True  # no dejar __pycache__ de los módulos de al lado
sys.path.insert(0, str(AQUI))
import codigo  # noqa: E402,F401  (deja en sys.path las carpetas de codigo/)
import ambiguedad  # noqa: E402
import auditoria  # noqa: E402
import categorias  # noqa: E402
import cercania  # noqa: E402
import cobertura  # noqa: E402
import colorimetria  # noqa: E402
import exportes  # noqa: E402
import exportes_sqlite  # noqa: E402
import manifiesto  # noqa: E402
import normalizacion  # noqa: E402
import revision  # noqa: E402

# El generador se llama generar-tabla.py (con guion): no se puede importar con `import`.
_especificacion = importlib.util.spec_from_file_location("generar_tabla", AQUI / "generar-tabla.py")
gt = importlib.util.module_from_spec(_especificacion)
_especificacion.loader.exec_module(gt)

REAL = {}  # los CSV reales, leídos una vez; cada prueba trabaja con copias (ver real())


def preparar():
    """Lee los CSV reales, una sola vez por ejecución (cada módulo de pruebas lo pide en su setUpModule)."""
    if REAL:
        return
    REAL["anotada"] = gt.leer(gt.ANOTADA, gt.COLUMNAS_ANOTADA)
    REAL["completa"] = gt.leer_completa()
    REAL["significados"] = gt.leer(gt.SIGNIFICADOS, gt.COLUMNAS_SIGNIFICADOS)
    REAL["lexico"] = gt.leer(gt.LEXICO, gt.COLUMNAS_LEXICO)
    REAL["referencias"] = gt.leer(gt.REFERENCIAS, gt.COLUMNAS_REFERENCIAS)
    REAL["evidencia"] = gt.leer(gt.EVIDENCIA, gt.COLUMNAS_EVIDENCIA)
    REAL["culturales"] = gt.leer(gt.CULTURALES, gt.COLUMNAS_CULTURALES)
    REAL["categorias"] = gt.leer(gt.CATEGORIAS, categorias.COLUMNAS)
    REAL["revisiones"] = gt.leer(gt.REVISIONES, revision.COLUMNAS)
    REAL["colisiones_revisadas"] = gt.leer(gt.COLISIONES_REVISADAS, gt.COLUMNAS_COLISIONES)


def real(nombre):
    """Copia de los datos reales para romperla sin tocar los demás.

    Casi todos son listas de filas (diccionarios de texto): copiar cada fila basta y cuesta mucho menos que deepcopy.
    """
    datos = REAL[nombre]
    if isinstance(datos, list) and all(isinstance(fila, dict) for fila in datos[:1]):
        return [dict(fila) for fila in datos]
    return copy.deepcopy(datos)


def escribir_csv(ruta, columnas, filas):
    with ruta.open("w", encoding="utf-8", newline="") as f:
        escritor = csv.DictWriter(f, fieldnames=columnas, lineterminator="\n")
        escritor.writeheader()
        escritor.writerows(filas)
