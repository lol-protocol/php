"""Pone generator/ en sys.path para que los scripts de bin/ encuentren los paquetes (nucleo, construccion, qa…).

Cada script lo importa primero: `import _arranque  # noqa: F401`."""
import sys
from pathlib import Path

GENERADOR = Path(__file__).resolve().parent.parent
if str(GENERADOR) not in sys.path:
    sys.path.insert(0, str(GENERADOR))
