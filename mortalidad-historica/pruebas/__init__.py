"""Pruebas de mortalidad-historica: el validador, la generación y las consultas.

  python3 -m unittest -v pruebas

Los datos de prueba son inventados y viven en directorios temporales: no tocan datos/.
Cada módulo test_*.py prueba una parte; apoyo.py guarda lo que comparten. `python3 -m unittest pruebas` los encuentra
todos con load_tests.
"""
from pathlib import Path


def load_tests(cargador, pruebas, patron):
    carpeta = Path(__file__).resolve().parent
    return cargador.discover(str(carpeta), pattern="test_*.py", top_level_dir=str(carpeta.parent))
