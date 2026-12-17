"""Configuración común de las pruebas: el generador, sus scripts (bin/) y los módulos de apoyo (apoyo/) en sys.path."""
import sys
from pathlib import Path

AQUI = Path(__file__).resolve().parent
GENERADOR = AQUI.parent / "generator"
for carpeta in (GENERADOR, GENERADOR / "bin", AQUI / "apoyo"):
    if str(carpeta) not in sys.path:
        sys.path.insert(0, str(carpeta))
