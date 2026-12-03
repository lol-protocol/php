"""Configuración común de las pruebas: el generador y esta carpeta (con los módulos de apoyo `apoyo_*.py`) en sys.path."""
import sys
from pathlib import Path

AQUI = Path(__file__).resolve().parent
for carpeta in (AQUI.parent / "generator", AQUI):
    if str(carpeta) not in sys.path:
        sys.path.insert(0, str(carpeta))
