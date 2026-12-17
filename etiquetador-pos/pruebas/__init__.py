"""Pruebas de etiquetador-pos. Uso, desde la carpeta del proyecto: python3 -m unittest -v pruebas

Solo biblioteca estándar y sin red: usan el modelo guardado (modelo/spa.json.gz), el léxico de
Listado-colores y corpus diminutos escritos aquí. La precisión contra el corpus real la miden
evaluar.py y entrenar.py --comprobar, que la CI corre después de bajar el corpus.

Cada módulo de esta carpeta (test_*.py) prueba una parte; `python3 -m unittest pruebas` los
encuentra todos con load_tests.
"""
from pathlib import Path


def load_tests(cargador, pruebas, patron):
    carpeta = Path(__file__).resolve().parent
    return cargador.discover(str(carpeta), pattern="test_*.py", top_level_dir=str(carpeta.parent))
