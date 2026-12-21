"""Pruebas de signos-zodiacales: coherencia de los datos, las consultas de zodiaco.py y lo que genera generar.py.

Uso, desde la carpeta del proyecto:  python3 -m unittest -v pruebas
Solo usa la biblioteca estándar. Cada módulo de esta carpeta (test_*.py) prueba un tema; apoyo.py guarda lo que
comparten. `python3 -m unittest pruebas` los encuentra todos con load_tests.
"""
from pathlib import Path


def load_tests(cargador, pruebas, patron):
    carpeta = Path(__file__).resolve().parent
    return cargador.discover(str(carpeta), pattern="test_*.py", top_level_dir=str(carpeta.parent))
